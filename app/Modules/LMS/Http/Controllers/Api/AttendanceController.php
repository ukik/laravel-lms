<?php
namespace App\Modules\LMS\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AttendanceSession;
use App\Models\StudentEnrollment;
use App\Models\TeacherAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class AttendanceController extends Controller {
 public function index(Request $r): JsonResponse { $o=$r->attributes->get('activeOrganization'); $this->authorize('viewAny', [AttendanceSession::class, (int) $o->id]); $q=AttendanceSession::where('organization_id',$o->id)->with('classroom:id,name,code')->withCount('records')->latest('attendance_date'); if($r->user()->hasOrganizationRole($o->id,['TEACHER'])) { $assignments=TeacherAssignment::where('organization_id',$o->id)->where('teacher_id',$r->user()->id)->where('status','ACTIVE')->get(['classroom_id','academic_year_id']); if($assignments->isEmpty()) $q->whereRaw('1 = 0'); else $q->where(function($scope)use($assignments){foreach($assignments as $assignment)$scope->orWhere(fn($item)=>$item->where('classroom_id',$assignment->classroom_id)->where('academic_year_id',$assignment->academic_year_id));}); } if($r->filled('classroom_id'))$q->where('classroom_id',$r->integer('classroom_id')); if($r->filled('date'))$q->whereDate('attendance_date',$r->input('date')); return response()->json(['success'=>true,'data'=>$q->get()]); }
 public function store(Request $r): JsonResponse { $o=$r->attributes->get('activeOrganization'); $d=$r->validate(['classroom_id'=>['required','integer',Rule::exists('classrooms','id')->where('organization_id',$o->id)],'academic_year_id'=>['nullable','integer',Rule::exists('academic_years','id')->where('organization_id',$o->id)],'title'=>'required|string|max:160','attendance_date'=>'required|date']); $this->authorize('create', [AttendanceSession::class, (int) $o->id, (int) $d['classroom_id'], isset($d['academic_year_id']) ? (int) $d['academic_year_id'] : null]); $s=AttendanceSession::create([...$d,'organization_id'=>$o->id,'created_by'=>$r->user()->id]); return response()->json(['success'=>true,'data'=>$s],201); }
 public function show(Request $r,int $id): JsonResponse { $s=$this->session($r,$id); $this->authorize('view', $s); $s->load(['classroom:id,name,code','records.student:id,name,email']); $records=$s->records->keyBy('student_id'); $students=StudentEnrollment::where('organization_id',$s->organization_id)->where('classroom_id',$s->classroom_id)->when($s->academic_year_id,fn($q)=>$q->where('academic_year_id',$s->academic_year_id))->where('status','ACTIVE')->with('student:id,name,email')->get()->map(fn($e)=>['student'=>$e->student,'attendance'=>$records->get($e->student_id)]); return response()->json(['success'=>true,'data'=>['session'=>$s,'students'=>$students]]); }
 public function mark(Request $r,int $id): JsonResponse { $s=$this->session($r,$id); $this->authorize('manage', $s); $d=$r->validate(['records'=>'required|array|min:1','records.*.student_id'=>'required|integer','records.*.status'=>['required',Rule::in(['PRESENT','ABSENT','LATE','EXCUSED'])],'records.*.note'=>'nullable|string|max:2000']); $ids=collect($d['records'])->pluck('student_id'); if($ids->duplicates()->isNotEmpty())return response()->json(['success'=>false,'message'=>'Duplicate student in attendance payload.'],422); $eligible=StudentEnrollment::where('organization_id',$s->organization_id)->where('classroom_id',$s->classroom_id)->when($s->academic_year_id,fn($q)=>$q->where('academic_year_id',$s->academic_year_id))->where('status','ACTIVE')->whereIn('student_id',$ids)->pluck('student_id'); if($eligible->count()!==$ids->count())return response()->json(['success'=>false,'message'=>'One or more students are not actively enrolled in this classroom.'],422); DB::transaction(function() use($s,$d,$r){ $now=now(); $rows=collect($d['records'])->map(fn($item)=>['attendance_session_id'=>$s->id,'student_id'=>$item['student_id'],'status'=>$item['status'],'note'=>$item['note']??null,'marked_by'=>$r->user()->id,'created_at'=>$now,'updated_at'=>$now])->all(); $s->records()->upsert($rows,['attendance_session_id','student_id'],['status','note','marked_by','updated_at']); }); return response()->json(['success'=>true,'message'=>'Attendance saved.','data'=>$s->records()->with('student:id,name,email')->get()]); }
 public function update(Request $r,int $id): JsonResponse {
  $s=$this->session($r,$id);
  $this->authorize('manage',$s);
  $d=$r->validate(['title'=>'required|string|max:160','attendance_date'=>'required|date']);
  $s->update($d);
  return response()->json(['success'=>true,'message'=>'Attendance session updated.','data'=>$s->fresh()]);
 }
 public function destroy(Request $r,int $id): JsonResponse {
  $s=$this->session($r,$id);
  $this->authorize('manage',$s);
  DB::transaction(function() use($s){$s->records()->delete();$s->delete();});
  return response()->json(['success'=>true,'message'=>'Attendance session deleted.']);
 }
 public function mine(Request $r): JsonResponse { $o=$r->attributes->get('activeOrganization'); $data=\App\Models\AttendanceRecord::where('student_id',$r->user()->id)->whereHas('session',fn($q)=>$q->where('organization_id',$o->id))->with('session:id,classroom_id,title,attendance_date')->latest('id')->get(); return response()->json(['success'=>true,'data'=>$data]); }
 private function session(Request $r,int $id): AttendanceSession { $o=$r->attributes->get('activeOrganization'); return AttendanceSession::where('organization_id',$o->id)->findOrFail($id); }
}