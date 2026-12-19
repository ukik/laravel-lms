<?php
namespace App\Modules\LMS\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
class CourseLearningController extends Controller {
 public function catalog(Request $request): JsonResponse {
  $org=$request->attributes->get('activeOrganization');
  $courses=Course::where('organization_id',$org->id)->where('status','PUBLISHED')->where('visibility','PUBLIC')
   ->withCount(['lessons'=>fn($q)=>$q->where('status','PUBLISHED'),'reviews'=>fn($q)=>$q->where('organization_id',$org->id)])
   ->withAvg(['reviews'=>fn($q)=>$q->where('organization_id',$org->id)],'rating')->latest('id')->get();
  return response()->json(['success'=>true,'data'=>$courses]);
 }
 public function myCourse(Request $request,int $courseId): JsonResponse {
  $org=$request->attributes->get('activeOrganization');
  $enrollment=CourseEnrollment::where('organization_id',$org->id)->where('course_id',$courseId)
   ->where('user_id',$request->user()->id)->whereIn('status',['ACTIVE','COMPLETED'])->with('course')->firstOrFail();
  $lessons=Lesson::where('course_id',$courseId)->where('status','PUBLISHED')->withCount(['reactions'=>fn($q)=>$q->where('organization_id',$org->id)])
   ->withExists(['reactions as reacted_by_me'=>fn($q)=>$q->where('organization_id',$org->id)->where('user_id',$request->user()->id)])
   ->orderBy('position')->get();
  $progress=LessonProgress::where('course_enrollment_id',$enrollment->id)->get()->keyBy('lesson_id');
  return response()->json(['success'=>true,'data'=>[
   'enrollment'=>$enrollment,'course'=>$enrollment->course,'lessons'=>$lessons,'progress'=>$progress
  ]]);
 }
 public function enroll(Request $request,int $courseId): JsonResponse {
  $org=$request->attributes->get('activeOrganization');
  $course=Course::where('organization_id',$org->id)->where('status','PUBLISHED')->where('visibility','PUBLIC')->findOrFail($courseId);
  $student=$request->user()->organizations()->whereKey($org->id)->wherePivot('status','ACTIVE')->wherePivot('role','STUDENT')->exists();
  if(!$student) return response()->json(['success'=>false,'message'=>'Only active students can enroll in a course.'],403);
  if((float)$course->price>0) return response()->json(['success'=>false,'message'=>'This course requires payment. Paid enrollment will be available with the payment module.'],402);
  $enrollment=CourseEnrollment::firstOrCreate(['course_id'=>$course->id,'user_id'=>$request->user()->id],[
   'organization_id'=>$org->id,'status'=>'ACTIVE','enrolled_at'=>now()
  ]);
  return response()->json(['success'=>true,'message'=>$enrollment->wasRecentlyCreated?'Course enrollment successful.':'You are already enrolled in this course.','data'=>$enrollment],$enrollment->wasRecentlyCreated?201:200);
 }
 public function myCourses(Request $request): JsonResponse {
  $org=$request->attributes->get('activeOrganization');
  $data=CourseEnrollment::where('organization_id',$org->id)->where('user_id',$request->user()->id)->whereIn('status',['ACTIVE','COMPLETED'])
   ->with(['course'=>fn($q)=>$q->withCount('lessons')])->latest('id')->get();
  return response()->json(['success'=>true,'data'=>$data]);
 }
 public function progress(Request $request,int $courseId,int $lessonId): JsonResponse {
  $org=$request->attributes->get('activeOrganization');
  $enrollment=CourseEnrollment::where('organization_id',$org->id)->where('course_id',$courseId)
   ->where('user_id',$request->user()->id)->where('status','ACTIVE')->firstOrFail();
  $lesson=Lesson::where('course_id',$courseId)->where('status','PUBLISHED')->findOrFail($lessonId);
  $data=$request->validate([
   'last_position_seconds'=>array_filter(['sometimes','integer','min:0',$lesson->duration_seconds !== null ? 'max:'.$lesson->duration_seconds : null]),
   'completed'=>['sometimes','boolean']
  ]);
  $progress=LessonProgress::firstOrNew(['course_enrollment_id'=>$enrollment->id,'lesson_id'=>$lesson->id]);
  if(array_key_exists('last_position_seconds',$data)) $progress->last_position_seconds=$data['last_position_seconds'];
  if(($data['completed']??false)===true) $progress->completed_at=now();
  $progress->save();
  $total=Lesson::where('course_id',$courseId)->where('status','PUBLISHED')->count();
  $done=LessonProgress::where('course_enrollment_id',$enrollment->id)->whereNotNull('completed_at')
   ->whereHas('lesson',fn($q)=>$q->where('status','PUBLISHED'))->count();
  if($total>0 && $done>=$total) $enrollment->update(['status'=>'COMPLETED','completed_at'=>now()]);
  return response()->json(['success'=>true,'message'=>'Lesson progress saved successfully.','data'=>[
   'progress'=>$progress,'completed_lessons'=>$done,'total_lessons'=>$total
  ]]);
 }
}