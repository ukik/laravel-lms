<?php
namespace App\Modules\LMS\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\TeacherAssignment;
use App\Services\SubscriptionLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
class CourseController extends Controller {
 public function index(Request $request): JsonResponse {
  $org=$request->attributes->get('activeOrganization');
  $this->authorize('viewAny', [Course::class, (int) $org->id]);
  $query=Course::where('organization_id',$org->id);
  if($request->user()->hasOrganizationRole($org->id,['TEACHER'])) $query->whereHas('teacherAssignment',fn($q)=>$q->where('organization_id',$org->id)->where('teacher_id',$request->user()->id)->where('status','ACTIVE'));
  return response()->json(['success'=>true,'data'=>$query->withCount('lessons')->latest('id')->get()]);
 }
 public function store(Request $request, SubscriptionLimitService $limits): JsonResponse {
  $org=$request->attributes->get('activeOrganization');
  $data=$request->validate([
   'title'=>['required','string','max:180'],'slug'=>['nullable','string','max:190','alpha_dash',Rule::unique('courses','slug')->where('organization_id',$org->id)],
   'description'=>['nullable','string','max:10000'],'visibility'=>['sometimes',Rule::in(['PUBLIC','PRIVATE'])],
   'status'=>['sometimes',Rule::in(['DRAFT','PUBLISHED','ARCHIVED'])],'price'=>['sometimes','numeric','min:0'],'currency'=>['sometimes','string','size:3'],'teacher_assignment_id'=>['sometimes','nullable','integer',Rule::exists('teacher_assignments','id')->where('organization_id',$org->id)->where('status','ACTIVE')]
  ]);
  if($request->user()->hasOrganizationRole($org->id,['TEACHER'])) {
   abort_if((float)($data['price']??0)>0 || isset($data['currency']),403,'Only OWNER and ADMIN can configure course pricing.');
  }
  $assignment=isset($data['teacher_assignment_id']) ? TeacherAssignment::where('organization_id',$org->id)->findOrFail($data['teacher_assignment_id']) : null;
  $this->authorize('create', [Course::class, (int) $org->id, $assignment]);
  $slug=$data['slug']??Str::slug($data['title']);
  $course = DB::transaction(function () use ($org, $slug, $data, $request, $limits) {
   // Serialize course creation to prevent concurrent requests exceeding the plan limit.
   $organization = Organization::whereKey($org->id)->lockForUpdate()->firstOrFail();
   $limits->ensureCanCreateCourse($organization);

   if(Course::where('organization_id',$organization->id)->where('slug',$slug)->exists()) {
    return null;
   }

   return Course::create([...$data,'slug'=>$slug,'organization_id'=>$organization->id,'created_by'=>$request->user()->id]);
  });
  if (!$course) return response()->json(['success'=>false,'message'=>'Course slug is already in use.','errors'=>['slug'=>['Please provide another slug.']]],422);
  return response()->json(['success'=>true,'message'=>'Course created successfully.','data'=>$course],201);
 }
 public function show(Request $request,int $id): JsonResponse {
  $org=$request->attributes->get('activeOrganization');
  $course=Course::where('organization_id',$org->id)->with(['lessons'=>fn($q)=>$q->orderBy('position')])->withCount('lessons')->findOrFail($id);
  $this->authorize('view', $course);
  return response()->json(['success'=>true,'data'=>$course]);
 }
 public function update(Request $request,int $id): JsonResponse {
  $org=$request->attributes->get('activeOrganization'); $course=Course::where('organization_id',$org->id)->findOrFail($id);
  $this->authorize('update', $course);
  $data=$request->validate([
   'title'=>['sometimes','required','string','max:180'],'slug'=>['sometimes','required','string','max:190','alpha_dash',Rule::unique('courses','slug')->where('organization_id',$org->id)->ignore($course->id)],
   'description'=>['sometimes','nullable','string','max:10000'],'visibility'=>['sometimes',Rule::in(['PUBLIC','PRIVATE'])],
   'status'=>['sometimes',Rule::in(['DRAFT','PUBLISHED','ARCHIVED'])],'price'=>['sometimes','numeric','min:0'],'currency'=>['sometimes','string','size:3'],'teacher_assignment_id'=>['sometimes','nullable','integer',Rule::exists('teacher_assignments','id')->where(fn($q)=>$q->where('organization_id',$org->id)->where(fn($scope)=>$scope->where('status','ACTIVE')->orWhere('id',$course->teacher_assignment_id)))]
  ]);
  if($request->user()->hasOrganizationRole($org->id,['TEACHER'])) abort_if(array_key_exists('price',$data)||array_key_exists('currency',$data),403,'Only OWNER and ADMIN can configure course pricing.');
  if(isset($data['teacher_assignment_id'])) { $assignment=TeacherAssignment::where('organization_id',$org->id)->findOrFail($data['teacher_assignment_id']); $this->authorize('create', [Course::class, (int) $org->id, $assignment]); }
  $course->update($data); return response()->json(['success'=>true,'message'=>'Course updated successfully.','data'=>$course->fresh()]);
 }
 public function destroy(Request $request,int $id): JsonResponse {
  $org=$request->attributes->get('activeOrganization'); $course=Course::where('organization_id',$org->id)->findOrFail($id);
  $this->authorize('delete', $course);
  if($course->enrollments()->exists()||$course->lessons()->exists()||$course->assessments()->exists()||$course->assignments()->exists()) return response()->json(['success'=>false,'message'=>'Course cannot be deleted while it has learning records. Archive the course instead.'],422);
  $course->delete(); return response()->json(['success'=>true,'message'=>'Course deleted successfully.']);
 }
 public function lessons(Request $request,int $courseId): JsonResponse {
  $course=$this->findCourse($request,$courseId); $this->authorize('view', $course);
  return response()->json(['success'=>true,'data'=>$course->lessons()->orderBy('position')->get()]);
 }
 public function storeLesson(Request $request,int $courseId): JsonResponse {
  $course=$this->findCourse($request,$courseId); $this->authorize('update', $course); $data=$request->validate($this->lessonRules($course));
  $lesson=$course->lessons()->create($data);
  return response()->json(['success'=>true,'message'=>'Lesson created successfully.','data'=>$lesson],201);
 }
 public function updateLesson(Request $request,int $courseId,int $lessonId): JsonResponse {
  $course=$this->findCourse($request,$courseId); $this->authorize('update', $course); $lesson=$course->lessons()->findOrFail($lessonId);
  $data=$request->validate($this->lessonRules($course,$lesson)); $lesson->update($data);
  return response()->json(['success'=>true,'message'=>'Lesson updated successfully.','data'=>$lesson->fresh()]);
 }
 public function destroyLesson(Request $request,int $courseId,int $lessonId): JsonResponse {
  $course=$this->findCourse($request,$courseId); $this->authorize('update', $course); $lesson=$course->lessons()->findOrFail($lessonId);
  if($lesson->progress()->exists()||$lesson->attachments()->exists()||$lesson->videoAsset()->exists()) return response()->json(['success'=>false,'message'=>'Lesson cannot be deleted while it has learning records or uploaded files.'],422);
  $lesson->delete(); return response()->json(['success'=>true,'message'=>'Lesson deleted successfully.']);
 }
 private function findCourse(Request $request,int $id): Course {
  $org=$request->attributes->get('activeOrganization'); return Course::where('organization_id',$org->id)->findOrFail($id);
 }
 private function lessonRules(Course $course,?Lesson $lesson=null): array {
  $slug=Rule::unique('lessons','slug')->where('course_id',$course->id); if($lesson) $slug->ignore($lesson->id);
  return [
   'title'=>[$lesson?'sometimes':'required','string','max:180'],'slug'=>[$lesson?'sometimes':'required','string','max:190','alpha_dash',$slug],
   'type'=>['sometimes',Rule::in(['VIDEO','ARTICLE','FILE','LIVE'])],'content'=>['sometimes','nullable','array'],
   'video_provider'=>['sometimes','nullable',Rule::in(['YOUTUBE','VIMEO','OWN'])],'video_id'=>['sometimes','nullable','string','max:255'],
   'duration_seconds'=>['sometimes','integer','min:0'],'position'=>['sometimes','integer','min:0'],
   'is_preview'=>['sometimes','boolean'],'status'=>['sometimes',Rule::in(['DRAFT','PUBLISHED'])]
  ];
 }
}