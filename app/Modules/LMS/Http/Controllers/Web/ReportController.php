<?php

namespace App\Modules\LMS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\AssessmentAttempt;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\StudentEnrollment;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private function org(Request $request) { return $request->attributes->get('activeOrganization'); }
    private function authorizeReport(Request $request): void
    {
        $org=$this->org($request);
        abort_unless($request->user()->hasOrganizationPermission($org->id,'report.view'),403);
        abort_if($request->user()->hasOrganizationRole($org->id,['TEACHER']),403,'Organization-wide reports are restricted to OWNER and ADMIN.');
    }

    public function overview(Request $request)
    {
        $this->authorizeReport($request); $id=$this->org($request)->id;
        $attendance=AttendanceRecord::whereHas('session',fn($q)=>$q->where('organization_id',$id)->whereDate('attendance_date',today()))->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total','status');
        $stats=[
            'students'=>StudentEnrollment::where('organization_id',$id)->where('status','ACTIVE')->distinct()->count('student_id'),
            'teachers'=>TeacherAssignment::where('organization_id',$id)->where('status','ACTIVE')->distinct()->count('teacher_id'),
            'published_courses'=>Course::where('organization_id',$id)->where('status','PUBLISHED')->count(),
            'active_course_enrollments'=>CourseEnrollment::where('organization_id',$id)->where('status','ACTIVE')->count(),
            'completed_course_enrollments'=>CourseEnrollment::where('organization_id',$id)->where('status','COMPLETED')->count(),
            'attendance_today'=>['present'=>(int)($attendance['PRESENT']??0),'absent'=>(int)($attendance['ABSENT']??0),'late'=>(int)($attendance['LATE']??0),'excused'=>(int)($attendance['EXCUSED']??0)],
            'published_announcements'=>Announcement::where('organization_id',$id)->where('status','PUBLISHED')->count(),
        ];
        return view('lms.reports.overview',compact('stats'));
    }

    public function courses(Request $request)
    {
        $this->authorizeReport($request); $id=$this->org($request)->id;
        $courses=Course::where('organization_id',$id)->withCount(['enrollments','enrollments as active_enrollments_count'=>fn($q)=>$q->where('status','ACTIVE'),'enrollments as completed_enrollments_count'=>fn($q)=>$q->where('status','COMPLETED'),'lessons as published_lessons_count'=>fn($q)=>$q->where('status','PUBLISHED'),'assessments'])->orderBy('title')->paginate(25);
        return view('lms.reports.courses',compact('courses'));
    }

    public function attendance(Request $request)
    {
        $this->authorizeReport($request); $id=$this->org($request)->id;
        $filters=$request->validate(['date_from'=>['nullable','date'],'date_to'=>['nullable','date','after_or_equal:date_from'],'classroom_id'=>['nullable','integer']]);
        $query=AttendanceRecord::whereHas('session',fn($q)=>$q->where('organization_id',$id)->when($filters['date_from']??null,fn($x,$d)=>$x->whereDate('attendance_date','>=',$d))->when($filters['date_to']??null,fn($x,$d)=>$x->whereDate('attendance_date','<=',$d))->when($filters['classroom_id']??null,fn($x,$v)=>$x->where('classroom_id',$v)));
        $summary=(clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total','status');
        $sessions=AttendanceSession::where('organization_id',$id)->with('classroom:id,name,code')->withCount('records')->when($filters['date_from']??null,fn($q,$d)=>$q->whereDate('attendance_date','>=',$d))->when($filters['date_to']??null,fn($q,$d)=>$q->whereDate('attendance_date','<=',$d))->when($filters['classroom_id']??null,fn($q,$v)=>$q->where('classroom_id',$v))->latest('attendance_date')->paginate(25)->withQueryString();
        $classrooms=\App\Models\Classroom::where('organization_id',$id)->orderBy('name')->get();
        $counts=['PRESENT'=>(int)($summary['PRESENT']??0),'ABSENT'=>(int)($summary['ABSENT']??0),'LATE'=>(int)($summary['LATE']??0),'EXCUSED'=>(int)($summary['EXCUSED']??0)];
        return view('lms.reports.attendance',compact('sessions','classrooms','filters','counts'));
    }

    public function student(Request $request,int $studentId)
    {
        $this->authorizeReport($request); $id=$this->org($request)->id;
        abort_unless(StudentEnrollment::where('organization_id',$id)->where('student_id',$studentId)->exists(),404);
        $student=User::select('id','name','email')->findOrFail($studentId);
        $courses=CourseEnrollment::where('organization_id',$id)->where('user_id',$studentId)->with('course:id,title')->latest('id')->paginate(20, ['*'], 'courses_page')->withQueryString();
        $attendance=AttendanceRecord::where('student_id',$studentId)->whereHas('session',fn($q)=>$q->where('organization_id',$id))->with('session')->latest('id')->paginate(20);
        $attempts=AssessmentAttempt::where('organization_id',$id)->where('user_id',$studentId)->with('assessment:id,title')->latest('id')->paginate(20, ['*'], 'attempts_page')->withQueryString();
        $submissions=AssignmentSubmission::where('organization_id',$id)->where('user_id',$studentId)->with('assignment:id,title')->latest('id')->paginate(20, ['*'], 'submissions_page')->withQueryString();
        return view('lms.reports.student',compact('student','courses','attendance','attempts','submissions'));
    }
}
