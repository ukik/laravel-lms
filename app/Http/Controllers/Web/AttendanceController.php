<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\StudentEnrollment;
use App\Models\TeacherAssignment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    private function organization(Request $request) { return $request->attributes->get('activeOrganization'); }

    public function index(Request $request)
    {
        $org=$this->organization($request);
        $query=AttendanceSession::where('organization_id',$org->id)->with('classroom:id,name,code')->withCount('records')->latest('attendance_date');
        if($request->user()->hasOrganizationRole($org->id,['TEACHER'])) {
            $assignments=TeacherAssignment::where('organization_id',$org->id)->where('teacher_id',$request->user()->id)->where('status','ACTIVE')->get(['classroom_id','academic_year_id']);
            $query->where(function($scope) use($assignments) { foreach($assignments as $a) $scope->orWhere(fn($q)=>$q->where('classroom_id',$a->classroom_id)->where('academic_year_id',$a->academic_year_id)); });
            if($assignments->isEmpty()) $query->whereRaw('1=0');
        }
        $sessions=$query->paginate(25)->withQueryString();
        $isTeacher=$request->user()->hasOrganizationRole($org->id,['TEACHER']);
        $teacherAssignments=TeacherAssignment::where('organization_id',$org->id)
            ->where('teacher_id',$request->user()->id)->where('status','ACTIVE');
        $classrooms=\App\Models\Classroom::where('organization_id',$org->id)
            ->when($isTeacher,fn($q)=>$q->whereIn('id',(clone $teacherAssignments)->select('classroom_id')))
            ->orderBy('name')->get();
        $years=\App\Models\AcademicYear::where('organization_id',$org->id)
            ->when($isTeacher,fn($q)=>$q->whereIn('id',(clone $teacherAssignments)->select('academic_year_id')))
            ->orderByDesc('start_date')->get();
        return view('attendance.index',compact('sessions','classrooms','years'));
    }

    public function store(Request $request)
    {
        $org=$this->organization($request);
        $data=$request->validate([
            'classroom_id'=>['required','integer',Rule::exists('classrooms','id')->where('organization_id',$org->id)],
            'academic_year_id'=>['nullable','integer',Rule::exists('academic_years','id')->where('organization_id',$org->id)],
            'title'=>['required','string','max:160'],'attendance_date'=>['required','date'],
        ]);
        if($request->user()->hasOrganizationRole($org->id,['TEACHER'])) abort_unless(TeacherAssignment::where('organization_id',$org->id)->where('teacher_id',$request->user()->id)->where('classroom_id',$data['classroom_id'])->when($data['academic_year_id']??null,fn($q,$year)=>$q->where('academic_year_id',$year))->where('status','ACTIVE')->exists(),403);
        AttendanceSession::create([...$data,'organization_id'=>$org->id,'created_by'=>$request->user()->id]);
        return back()->with('success','Attendance session created.');
    }

    public function update(Request $request, int $id)
    {
        $org = $this->organization($request);
        $session = AttendanceSession::where('organization_id', $org->id)->findOrFail($id);
        if ($request->user()->hasOrganizationRole($org->id, ['TEACHER'])) {
            abort_unless(TeacherAssignment::where('organization_id', $org->id)->where('teacher_id', $request->user()->id)->where('classroom_id', $session->classroom_id)->when($session->academic_year_id, fn($q, $year) => $q->where('academic_year_id', $year))->where('status', 'ACTIVE')->exists(), 403);
        }
        $data = $request->validate(['title' => ['required', 'string', 'max:160'], 'attendance_date' => ['required', 'date']]);
        $session->update($data);
        return redirect()->route('web.attendance.index')->with('success', 'Attendance session updated.');
    }

    public function destroy(Request $request, int $id)
    {
        $org = $this->organization($request);
        $session = AttendanceSession::where('organization_id', $org->id)->findOrFail($id);
        if ($request->user()->hasOrganizationRole($org->id, ['TEACHER'])) {
            abort_unless(TeacherAssignment::where('organization_id', $org->id)->where('teacher_id', $request->user()->id)->where('classroom_id', $session->classroom_id)->when($session->academic_year_id, fn($q, $year) => $q->where('academic_year_id', $year))->where('status', 'ACTIVE')->exists(), 403);
        }
        DB::transaction(function () use ($session) {
            $session->records()->delete();
            $session->delete();
        });
        return redirect()->route('web.attendance.index')->with('success', 'Attendance session deleted.');
    }
    public function show(Request $request,int $id)
    {
        $org=$this->organization($request);
        $session=AttendanceSession::where('organization_id',$org->id)->with('classroom:id,name,code','records')->findOrFail($id);
        if($request->user()->hasOrganizationRole($org->id,['TEACHER'])) abort_unless(TeacherAssignment::where('organization_id',$org->id)->where('teacher_id',$request->user()->id)->where('classroom_id',$session->classroom_id)->when($session->academic_year_id,fn($q)=>$q->where('academic_year_id',$session->academic_year_id))->where('status','ACTIVE')->exists(),403);
        $records=$session->records->keyBy('student_id');
        $students=StudentEnrollment::where('organization_id',$org->id)->where('classroom_id',$session->classroom_id)->when($session->academic_year_id,fn($q)=>$q->where('academic_year_id',$session->academic_year_id))->where('status','ACTIVE')->with('student:id,name,email')->get();
        return view('attendance.show',compact('session','students','records'));
    }

    public function mark(Request $request,int $id)
    {
        $org=$this->organization($request);
        $session=AttendanceSession::where('organization_id',$org->id)->findOrFail($id);
        if($request->user()->hasOrganizationRole($org->id,['TEACHER'])) abort_unless(TeacherAssignment::where('organization_id',$org->id)->where('teacher_id',$request->user()->id)->where('classroom_id',$session->classroom_id)->when($session->academic_year_id,fn($q,$year)=>$q->where('academic_year_id',$year))->where('status','ACTIVE')->exists(),403);
        $data=$request->validate(['records'=>['required','array','min:1'],'records.*.student_id'=>['required','integer'],'records.*.status'=>['required',Rule::in(['PRESENT','ABSENT','LATE','EXCUSED'])],'records.*.note'=>['nullable','string','max:2000']]);
        $ids=collect($data['records'])->pluck('student_id');
        abort_if($ids->duplicates()->isNotEmpty(),422,'Duplicate student in attendance payload.');
        $eligible=StudentEnrollment::where('organization_id',$org->id)->where('classroom_id',$session->classroom_id)->when($session->academic_year_id,fn($q)=>$q->where('academic_year_id',$session->academic_year_id))->where('status','ACTIVE')->whereIn('student_id',$ids)->pluck('student_id');
        abort_unless($eligible->count()===$ids->count(),422,'Student enrollment does not match this classroom.');
        DB::transaction(function() use($session,$data,$request) {
            $now=now();
            $rows=collect($data['records'])->map(fn($item)=>['attendance_session_id'=>$session->id,'student_id'=>$item['student_id'],'status'=>$item['status'],'note'=>$item['note']??null,'marked_by'=>$request->user()->id,'created_at'=>$now,'updated_at'=>$now])->all();
            $session->records()->upsert($rows,['attendance_session_id','student_id'],['status','note','marked_by','updated_at']);
        });
        return back()->with('success','Attendance saved.');
    }

    public function mine(Request $request)
    {
        $org=$this->organization($request);
        $records=AttendanceRecord::where('student_id',$request->user()->id)->whereHas('session',fn($q)=>$q->where('organization_id',$org->id))->with('session.classroom')->latest('id')->paginate(25);
        return view('attendance.mine',compact('records'));
    }
}
