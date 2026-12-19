<?php
namespace App\Modules\LMS\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\AssessmentAnswer;
use App\Models\AssessmentAttempt;
use App\Models\Course;
use App\Models\CourseEnrollment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class AssessmentController extends Controller {
 public function index(Request $r,int $courseId): JsonResponse { $c=$this->course($r,$courseId); $this->authorize('view',$c); return response()->json(['success'=>true,'data'=>$c->assessments()->withCount('questions')->latest('id')->get()]); }
 public function store(Request $r,int $courseId): JsonResponse { $c=$this->course($r,$courseId); $this->authorize('update',$c); $d=$r->validate($this->assessmentRules()); $a=$c->assessments()->create([...$d,'organization_id'=>$c->organization_id,'created_by'=>$r->user()->id]); return response()->json(['success'=>true,'data'=>$a],201); }
 public function update(Request $r,int $courseId,int $assessmentId): JsonResponse { $a=$this->assessment($r,$courseId,$assessmentId); $this->authorize('manage',$a); $a->update($r->validate($this->assessmentRules(true))); return response()->json(['success'=>true,'data'=>$a->fresh()]); }
 public function destroy(Request $r,int $courseId,int $assessmentId): JsonResponse { $a=$this->assessment($r,$courseId,$assessmentId); $this->authorize('manage',$a); if($a->attempts()->exists()) return response()->json(['success'=>false,'message'=>'Assessment cannot be deleted while it has attempts. Archive the assessment instead.'],422); $a->delete(); return response()->json(['success'=>true,'message'=>'Assessment deleted.']); }
 public function questions(Request $r,int $courseId,int $assessmentId): JsonResponse {
  $a=$this->assessment($r,$courseId,$assessmentId);
  $this->authorize('view',$a);

  // Keep answer keys and explanations out of read-only learner/observer responses.
  $query=$a->questions()->orderBy('position');
  if(!$r->user()->hasOrganizationPermission($a->organization_id,'assessment.manage')) {
   $query->select(['id','assessment_id','question_text','question_type','options','points','position']);
  }

  return response()->json(['success'=>true,'data'=>$query->get()]);
 }
 public function storeQuestion(Request $r,int $courseId,int $assessmentId): JsonResponse { $a=$this->assessment($r,$courseId,$assessmentId); $this->authorize('manage',$a); if($a->attempts()->exists()) return response()->json(['success'=>false,'message'=>'Questions cannot be changed after an assessment attempt has started.'],422); $q=$a->questions()->create($r->validate($this->questionRules())); return response()->json(['success'=>true,'data'=>$q],201); }
 public function updateQuestion(Request $r,int $courseId,int $assessmentId,int $questionId): JsonResponse { $a=$this->assessment($r,$courseId,$assessmentId); $this->authorize('manage',$a); if($a->attempts()->exists()) return response()->json(['success'=>false,'message'=>'Questions cannot be changed after an assessment attempt has started.'],422); $q=$a->questions()->findOrFail($questionId); $q->update($r->validate($this->questionRules(true))); return response()->json(['success'=>true,'data'=>$q->fresh()]); }
 public function destroyQuestion(Request $r,int $courseId,int $assessmentId,int $questionId): JsonResponse { $a=$this->assessment($r,$courseId,$assessmentId); $this->authorize('manage',$a); if($a->attempts()->exists()) return response()->json(['success'=>false,'message'=>'Questions cannot be changed after an assessment attempt has started.'],422); $a->questions()->findOrFail($questionId)->delete(); return response()->json(['success'=>true,'message'=>'Question deleted.']); }
 public function available(Request $r): JsonResponse { $o=$r->attributes->get('activeOrganization'); $ids=CourseEnrollment::where('organization_id',$o->id)->where('user_id',$r->user()->id)->where('status','ACTIVE')->pluck('course_id'); $data=Assessment::where('organization_id',$o->id)->whereIn('course_id',$ids)->where('status','PUBLISHED')->where(fn($q)=>$q->whereNull('available_from')->orWhere('available_from','<=',now()))->where(fn($q)=>$q->whereNull('available_until')->orWhere('available_until','>=',now()))->with('course:id,title')->withCount('questions')->latest('id')->get(); return response()->json(['success'=>true,'data'=>$data]); }
 public function start(Request $r,int $assessmentId): JsonResponse {
 $o=$r->attributes->get('activeOrganization');
 $enrolled=CourseEnrollment::where('organization_id',$o->id)->where('user_id',$r->user()->id)
  ->where('status','ACTIVE')->whereHas('course.assessments',fn($q)=>$q->where('assessments.id',$assessmentId))->exists();
 if(!$enrolled) return response()->json(['success'=>false,'message'=>'Active course enrollment is required.'],403);
 $data=DB::transaction(function() use($o,$r,$assessmentId) {
  // Lock the assessment row so concurrent starts cannot consume the same attempt number.
  $a=Assessment::where('organization_id',$o->id)->where('status','PUBLISHED')
   ->lockForUpdate()->findOrFail($assessmentId);
  if(($a->available_from && now()->lt($a->available_from))||($a->available_until && now()->gt($a->available_until)))
   abort(403,'Assessment is not currently available.');
  $query=AssessmentAttempt::where('assessment_id',$a->id)->where('user_id',$r->user()->id);
  if((clone $query)->where('status','IN_PROGRESS')->exists())
   abort(409,'An attempt is already in progress.');
  $count=(clone $query)->count();
  if($count >= $a->max_attempts) abort(422,'Maximum attempts reached.');
  $attempt=AssessmentAttempt::create([
   'assessment_id'=>$a->id,'organization_id'=>$o->id,'user_id'=>$r->user()->id,
   'attempt_number'=>$count+1,'status'=>'IN_PROGRESS','started_at'=>now(),
   'max_score'=>$a->questions()->sum('points')
  ]);
  $questions=$a->questions()->get()->map(fn($q)=>[
   'id'=>$q->id,'question_text'=>$q->question_text,'question_type'=>$q->question_type,
   'options'=>$q->options,'points'=>$q->points,'position'=>$q->position
  ]);
  return ['attempt'=>$attempt,'assessment'=>$a,'questions'=>$questions];
 });
 return response()->json(['success'=>true,'data'=>[
  'attempt'=>$data['attempt'],
  'assessment'=>['id'=>$data['assessment']->id,'title'=>$data['assessment']->title,'time_limit_minutes'=>$data['assessment']->time_limit_minutes],
  'questions'=>$data['questions']
 ]],201);
 }
 public function submit(Request $r,int $assessmentId,int $attemptId): JsonResponse {
 $o=$r->attributes->get('activeOrganization');
 $d=$r->validate([
  'answers'=>'required|array',
  'answers.*.question_id'=>'required|integer',
  'answers.*.answer'=>'nullable'
 ]);
 $answerItems=collect($d['answers']);
 if($answerItems->pluck('question_id')->duplicates()->isNotEmpty())
  return response()->json(['success'=>false,'message'=>'Duplicate question in answer payload.'],422);
 $answerPayload=$answerItems->keyBy('question_id');
 $result=DB::transaction(function() use($r,$o,$assessmentId,$attemptId,$answerPayload) {
  $attempt=AssessmentAttempt::where('organization_id',$o->id)->where('assessment_id',$assessmentId)
   ->where('user_id',$r->user()->id)->where('status','IN_PROGRESS')
   ->lockForUpdate()->findOrFail($attemptId);
  $assessment=$attempt->assessment;
  if($assessment->time_limit_minutes && now()->gt($attempt->started_at->copy()->addMinutes($assessment->time_limit_minutes)))
   abort(422,'Assessment time limit has expired.');
  $questions=$assessment->questions()->get()->keyBy('id');
  $ids=$answerPayload->keys();
  if($ids->diff($questions->keys())->isNotEmpty())
   abort(422,'Invalid or duplicate question.');
  $score=0;
  $manual=false;
  foreach($questions as $question) {
   $item=$answerPayload->get($question->id);
   $answer=$item['answer']??null;
   if(is_array($answer)) $answer=array_values(array_filter($answer,fn($value)=>!(is_string($value)&&trim($value)==='')));
   $auto=in_array($question->question_type,['SINGLE_CHOICE','MULTIPLE_CHOICE','TRUE_FALSE'],true);
   $correct=$auto && $this->normalizeAnswer($answer)===$this->normalizeAnswer($question->correct_answer??[]);
   $earned=$correct?(float)$question->points:0;
   if(!$auto) $manual=true;
   else $score+=$earned;
   AssessmentAnswer::updateOrCreate(
    ['assessment_attempt_id'=>$attempt->id,'assessment_question_id'=>$question->id],
    ['answer'=>$answer,'is_correct'=>$auto?$correct:null,'earned_points'=>$earned,'graded_at'=>$auto?now():null]
   );
  }
  $attempt->update([
   'status'=>$manual?'SUBMITTED':'GRADED',
   'submitted_at'=>now(),
   'score'=>$score
  ]);
  return $attempt->fresh();
 });
 return response()->json([
  'success'=>true,
  'message'=>$result->status==='SUBMITTED'?'Submitted; manual grading is required.':'Submitted and auto-graded.',
  'data'=>['attempt'=>$result,'manual_grading_required'=>$result->status==='SUBMITTED']
 ]);
 }
 public function attempts(Request $r,int $courseId,int $assessmentId): JsonResponse {
  $assessment=$this->assessment($r,$courseId,$assessmentId); $this->authorize('view',$assessment);
  $data=AssessmentAttempt::where('assessment_id',$assessment->id)
   ->where('organization_id',$r->attributes->get('activeOrganization')->id)
   ->whereIn('status',['SUBMITTED','GRADED'])
   ->with(['user:id,name,email','answers.question:id,question_text,question_type,points'])
   ->latest('submitted_at')->paginate(20);
  return response()->json(['success'=>true,'data'=>$data]);
 }
 public function grade(Request $r,int $courseId,int $assessmentId,int $attemptId): JsonResponse {
 $o=$r->attributes->get('activeOrganization');
 $assessment=$this->assessment($r,$courseId,$assessmentId);
 $this->authorize('manage',$assessment);
 $r->validate([
  'grades'=>'required|array|min:1',
  'grades.*.question_id'=>'required|integer',
  'grades.*.earned_points'=>'required|numeric|min:0',
  'grades.*.feedback'=>'sometimes|nullable|string|max:5000',
 ]);
 $result=DB::transaction(function() use($r,$o,$courseId,$assessmentId,$attemptId) {
  $assessment=Assessment::where('organization_id',$o->id)->where('course_id',$this->course($r,$courseId)->id)->findOrFail($assessmentId);
  $attempt=AssessmentAttempt::where('organization_id',$o->id)->where('assessment_id',$assessment->id)
   ->whereIn('status',['SUBMITTED','GRADED'])->lockForUpdate()->findOrFail($attemptId);
  $answers=$attempt->answers()->with('question')->lockForUpdate()->get()->keyBy('assessment_question_id');
  $gradeIds=collect($r->input('grades'))->pluck('question_id');
  if($gradeIds->duplicates()->isNotEmpty()) {
   abort(422,'Duplicate question in grading payload.');
  }
  foreach($r->input('grades') as $grade) {
   $answer=$answers->get($grade['question_id']);
   if(!$answer || in_array($answer->question->question_type,['SINGLE_CHOICE','MULTIPLE_CHOICE','TRUE_FALSE'],true)) {
    abort(422,'Only submitted manual-answer questions can be graded.');
   }
   if((float)$grade['earned_points'] > (float)$answer->question->points) {
    abort(422,'Earned points cannot exceed the question points.');
   }
   $answer->update([
    'earned_points'=>$grade['earned_points'],
    'feedback'=>$grade['feedback']??null,
    'graded_at'=>now(),
    'graded_by'=>$r->user()->id,
   ]);
  }
  $answers=$attempt->answers()->get();
  $allGraded=$answers->every(fn($answer)=>$answer->graded_at !== null);
  $attempt->update([
   'score'=>$answers->sum(fn($answer)=>(float)$answer->earned_points),
   'status'=>$allGraded?'GRADED':'SUBMITTED',
  ]);
  return $attempt->fresh(['answers.question']);
 });
 return response()->json([
  'success'=>true,
  'message'=>$result->status==='GRADED'?'Assessment grading completed.':'Assessment grading saved; some answers still need grading.',
  'data'=>$result,
 ]);
 }
 public function result(Request $r,int $assessmentId,int $attemptId): JsonResponse { $o=$r->attributes->get('activeOrganization'); $a=AssessmentAttempt::where('organization_id',$o->id)->where('assessment_id',$assessmentId)->where('user_id',$r->user()->id)->with(['answers.question:id,question_text,question_type,explanation,points'])->findOrFail($attemptId); return response()->json(['success'=>true,'data'=>$a]); }
 private function course(Request $r,int $id): Course { $o=$r->attributes->get('activeOrganization'); return Course::where('organization_id',$o->id)->findOrFail($id); }
 private function assessment(Request $r,int $courseId,int $id): Assessment { return Assessment::where('course_id',$this->course($r,$courseId)->id)->findOrFail($id); }
 private function assessmentRules(bool $partial=false): array { $req=$partial?'sometimes|required':'required'; return ['title'=>[$req,'string','max:180'],'description'=>['sometimes','nullable','string','max:10000'],'type'=>['sometimes',Rule::in(['QUIZ','EXAM'])],'status'=>['sometimes',Rule::in(['DRAFT','PUBLISHED','ARCHIVED'])],'time_limit_minutes'=>['sometimes','nullable','integer','min:1','max:600'],'max_attempts'=>['sometimes','integer','min:1','max:20'],'available_from'=>['sometimes','nullable','date'],'available_until'=>['sometimes','nullable','date']]; }
 private function questionRules(bool $partial=false): array { $req=$partial?'sometimes|required':'required'; return ['question_text'=>[$req,'string','max:10000'],'question_type'=>[$req,Rule::in(['SINGLE_CHOICE','MULTIPLE_CHOICE','TRUE_FALSE','SHORT_ANSWER','ESSAY'])],'options'=>['sometimes','nullable','array'],'correct_answer'=>['sometimes','nullable','array'],'explanation'=>['sometimes','nullable','string','max:5000'],'points'=>['sometimes','numeric','min:0.01','max:10000'],'position'=>['sometimes','integer','min:0']]; }
 private function normalizeAnswer($answer): array { $v=is_array($answer)?$answer:[$answer]; $v=array_values(array_filter($v,fn($x)=>!(is_string($x)&&trim($x)===''))); $v=array_map(fn($x)=>is_string($x)?mb_strtolower(trim($x)):$x,$v); sort($v); return $v; }
}