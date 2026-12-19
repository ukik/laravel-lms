<?php
namespace App\Modules\LMS\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\StudentGuardian;
use App\Models\TeacherAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class AnnouncementController extends Controller {
 public function index(Request $r): JsonResponse { $o=$r->attributes->get('activeOrganization'); $q=Announcement::where('organization_id',$o->id)->with('classroom:id,name,code')->withCount('reads')->latest('id'); if($r->user()->hasOrganizationRole($o->id,['TEACHER'])) { $classroomIds=TeacherAssignment::where('organization_id',$o->id)->where('teacher_id',$r->user()->id)->where('status','ACTIVE')->pluck('classroom_id')->unique(); $q->where(fn($x)=>$x->whereNull('classroom_id')->orWhereIn('classroom_id',$classroomIds)); } if($r->filled('status'))$q->where('status',$r->input('status')); return response()->json(['success'=>true,'data'=>$q->get()]); }
 public function store(Request $r): JsonResponse { $o=$r->attributes->get('activeOrganization'); $d=$r->validate($this->rules($o->id)); $this->authorizeTeacherAnnouncement($r,$o->id,$d); $a=Announcement::create([...$d,'organization_id'=>$o->id,'created_by'=>$r->user()->id]); return response()->json(['success'=>true,'data'=>$a],201); }
 public function update(Request $r,int $id): JsonResponse { $a=$this->owned($r,$id); $d=$r->validate($this->rules($a->organization_id,true)); $this->authorizeTeacherAnnouncement($r,$a->organization_id,[...$a->only(['classroom_id','audience'] ),...$d],$a->created_by); $a->update($d); return response()->json(['success'=>true,'data'=>$a->fresh()]); }
 public function destroy(Request $r,int $id): JsonResponse { $a=$this->owned($r,$id); $this->authorizeTeacherAnnouncement($r,$a->organization_id,$a->only(['classroom_id','audience']),$a->created_by); $a->delete(); return response()->json(['success'=>true,'message'=>'Announcement deleted.']); }
 public function mine(Request $r): JsonResponse
 {
  $o=$r->attributes->get('activeOrganization');
  $user=$r->user();
  $membership=$user->organizations()->where('organizations.id',$o->id)->wherePivot('status','ACTIVE')->first();
  $role=strtoupper((string)$membership?->pivot?->role);
  $audience=match($role){'STUDENT'=>'STUDENTS','TEACHER'=>'TEACHERS','PARENT'=>'PARENTS',default=>$role};

  $q=Announcement::where('organization_id',$o->id)
   ->where('status','PUBLISHED')
   ->where(fn($x)=>$x->whereNull('published_at')->orWhere('published_at','<=',now()))
   ->where(fn($x)=>$x->whereNull('expires_at')->orWhere('expires_at','>=',now()));

  if($role==='TEACHER') {
   $classroomIds=TeacherAssignment::where('organization_id',$o->id)
    ->where('teacher_id',$user->id)->where('status','ACTIVE')->pluck('classroom_id')->unique();
   $q->where(fn($x)=>$x->whereNull('classroom_id')->orWhereIn('classroom_id',$classroomIds))
    ->where(fn($x)=>$x->where('audience','ALL')->orWhere('audience','TEACHERS')->orWhere('created_by',$user->id));
  } else {
   $q->where(fn($x)=>$x->where('audience','ALL')->orWhere('audience',$audience));
   $q->where(fn($x)=>$x->whereNull('classroom_id')
    ->orWhereIn('classroom_id',function($sub)use($o,$user){
     $sub->select('classroom_id')->from('student_enrollments')
      ->where('organization_id',$o->id)->where('student_id',$user->id)->where('status','ACTIVE');
    })
    ->orWhereIn('classroom_id',function($sub)use($o,$user){
     $sub->select('se.classroom_id')->from('student_enrollments as se')
      ->join('student_guardians as sg','sg.student_id','=','se.student_id')
      ->where('se.organization_id',$o->id)->where('sg.organization_id',$o->id)
      ->where('sg.guardian_id',$user->id)->where('sg.status','ACTIVE')->where('se.status','ACTIVE');
    }));
  }

  $data=$q->with('classroom:id,name,code')
   ->with(['reads'=>fn($x)=>$x->where('user_id',$user->id)])
   ->latest('published_at')->get()
   ->map(function($a){$a->is_read=$a->reads->isNotEmpty();unset($a->reads);return $a;});

  return response()->json(['success'=>true,'data'=>$data]);
 }

 public function read(Request $r,int $id): JsonResponse { $o=$r->attributes->get('activeOrganization'); $a=Announcement::where('organization_id',$o->id)->where('status','PUBLISHED')->findOrFail($id); AnnouncementRead::updateOrCreate(['announcement_id'=>$a->id,'user_id'=>$r->user()->id],['read_at'=>now()]); return response()->json(['success'=>true,'message'=>'Announcement marked as read.']); }
 private function authorizeTeacherAnnouncement(Request $r,int $organizationId,array $data,?int $creatorId=null): void {
  if(!$r->user()->hasOrganizationRole($organizationId,['TEACHER'])) return;
  $classroomId=$data['classroom_id']??null;
  abort_unless((int)($creatorId??$r->user()->id)===(int)$r->user()->id,403,'Teachers can only manage their own announcements.');
  abort_unless($classroomId!==null,403,'Teachers must target one of their assigned classrooms.');
  abort_unless(in_array($data['audience']??'STUDENTS',['STUDENTS','PARENTS'],true),403,'Teachers may only target students or parents.');
  abort_unless(TeacherAssignment::where('organization_id',$organizationId)->where('teacher_id',$r->user()->id)->where('classroom_id',$classroomId)->where('status','ACTIVE')->exists(),403,'The classroom is not assigned to this teacher.');
 }
 private function owned(Request $r,int $id): Announcement { $o=$r->attributes->get('activeOrganization'); return Announcement::where('organization_id',$o->id)->findOrFail($id); }
 private function rules(int $org,bool $partial=false): array { $req=$partial?'sometimes|required':'required'; return ['title'=>[$req,'string','max:180'],'body'=>[$req,'string','max:50000'],'audience'=>['sometimes',Rule::in(['ALL','STUDENTS','TEACHERS','PARENTS','OWNER','ADMIN'])],'classroom_id'=>['sometimes','nullable','integer',Rule::exists('classrooms','id')->where('organization_id',$org)],'status'=>['sometimes',Rule::in(['DRAFT','PUBLISHED','ARCHIVED'])],'published_at'=>['sometimes','nullable','date'],'expires_at'=>['sometimes','nullable','date']]; }
}