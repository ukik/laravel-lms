<?php

namespace App\Modules\LMS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\TeacherAssignment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnnouncementController extends Controller
{
    private function org(Request $request) { return $request->attributes->get('activeOrganization'); }

    public function index(Request $request)
    {
        $org=$this->org($request);
        $query=Announcement::where('organization_id',$org->id)->with('classroom:id,name,code')->withCount('reads')->latest('id');
        if($request->user()->hasOrganizationRole($org->id,['TEACHER'])) {
            $ids=TeacherAssignment::where('organization_id',$org->id)->where('teacher_id',$request->user()->id)->where('status','ACTIVE')->pluck('classroom_id')->unique();
            $query->where(fn($q)=>$q->whereNull('classroom_id')->orWhereIn('classroom_id',$ids));
        }
        $announcements=$query->paginate(25)->withQueryString();
        $isTeacher=$request->user()->hasOrganizationRole($org->id,['TEACHER']);
        $canManage=$request->user()->hasOrganizationPermission($org->id,'announcement.manage');
        $classrooms=\App\Models\Classroom::where('organization_id',$org->id)
            ->when($isTeacher,fn($q)=>$q->whereIn('id',TeacherAssignment::where('organization_id',$org->id)
                ->where('teacher_id',$request->user()->id)->where('status','ACTIVE')->select('classroom_id')))
            ->orderBy('name')->get();
        return view('lms.announcements.index',compact('announcements','classrooms','isTeacher','canManage'));
    }

    public function store(Request $request)
    {
        $org=$this->org($request); $data=$request->validate($this->rules($org->id));
        $this->authorizeTeacher($request,$org->id,$data);
        Announcement::create([...$data,'organization_id'=>$org->id,'created_by'=>$request->user()->id]);
        return back()->with('success','Announcement created.');
    }

    public function update(Request $request,int $id)
    {
        $org=$this->org($request); $item=Announcement::where('organization_id',$org->id)->findOrFail($id);
        $data=$request->validate($this->rules($org->id,true));
        $this->authorizeTeacher($request,$org->id,[...$item->only(['classroom_id','audience']),...$data],$item->created_by);
        $item->update($data);
        return back()->with('success','Announcement updated.');
    }

    public function destroy(Request $request,int $id)
    {
        $org=$this->org($request); $item=Announcement::where('organization_id',$org->id)->findOrFail($id);
        $this->authorizeTeacher($request,$org->id,$item->only(['classroom_id','audience']),$item->created_by);
        $item->delete();
        return back()->with('success','Announcement deleted.');
    }

    public function mine(Request $request)
    {
        $org=$this->org($request); $user=$request->user();
        $membership=$user->organizations()->where('organizations.id',$org->id)->wherePivot('status','ACTIVE')->first();
        $role=strtoupper((string)$membership?->pivot?->role);
        $audience=match($role){'STUDENT'=>'STUDENTS','TEACHER'=>'TEACHERS','PARENT'=>'PARENTS',default=>$role};
        $query=Announcement::where('organization_id',$org->id)->where('status','PUBLISHED')
            ->where(fn($q)=>$q->whereNull('published_at')->orWhere('published_at','<=',now()))
            ->where(fn($q)=>$q->whereNull('expires_at')->orWhere('expires_at','>=',now()));
        if($role==='TEACHER') {
            $ids=TeacherAssignment::where('organization_id',$org->id)->where('teacher_id',$user->id)->where('status','ACTIVE')->pluck('classroom_id')->unique();
            $query->where(fn($q)=>$q->whereNull('classroom_id')->orWhereIn('classroom_id',$ids))
                ->where(fn($q)=>$q->whereIn('audience',['ALL','TEACHERS'])->orWhere('created_by',$user->id));
        } elseif($role==='STUDENT') {
            $query->whereIn('audience',['ALL','STUDENTS'])->where(fn($q)=>$q->whereNull('classroom_id')
                ->orWhereIn('classroom_id',function($sub)use($org,$user){
                    $sub->select('classroom_id')->from('student_enrollments')->where('organization_id',$org->id)
                        ->where('student_id',$user->id)->where('status','ACTIVE');
                }));
        } elseif($role==='PARENT') {
            $query->whereIn('audience',['ALL','PARENTS'])->where(fn($q)=>$q->whereNull('classroom_id')
                ->orWhereIn('classroom_id',function($sub)use($org,$user){
                    $sub->select('se.classroom_id')->from('student_enrollments as se')
                        ->join('student_guardians as sg','sg.student_id','=','se.student_id')
                        ->where('se.organization_id',$org->id)->where('sg.organization_id',$org->id)
                        ->where('sg.guardian_id',$user->id)->where('sg.status','ACTIVE')->where('se.status','ACTIVE');
                }));
        } else {
            $query->whereIn('audience',['ALL',$audience]);
        }
        $announcements=$query->with('classroom:id,name,code')->with(['reads'=>fn($q)=>$q->where('user_id',$user->id)])->latest('published_at')->paginate(20);
        return view('lms.announcements.mine',compact('announcements'));
    }

    public function read(Request $request,int $id)
    {
        $org=$this->org($request); $user=$request->user();
        $membership=$user->organizations()->where('organizations.id',$org->id)->wherePivot('status','ACTIVE')->first();
        abort_unless($membership,403);

        $role=strtoupper((string)$membership->pivot->role);
        $audience=match($role){'STUDENT'=>'STUDENTS','TEACHER'=>'TEACHERS','PARENT'=>'PARENTS',default=>$role};
        $query=Announcement::where('organization_id',$org->id)->where('status','PUBLISHED')
            ->where(fn($q)=>$q->whereNull('published_at')->orWhere('published_at','<=',now()))
            ->where(fn($q)=>$q->whereNull('expires_at')->orWhere('expires_at','>=',now()));

        if($role==='TEACHER') {
            $classroomIds=TeacherAssignment::where('organization_id',$org->id)->where('teacher_id',$user->id)
                ->where('status','ACTIVE')->pluck('classroom_id')->unique();
            $query->where(fn($q)=>$q->whereNull('classroom_id')->orWhereIn('classroom_id',$classroomIds))
                ->where(fn($q)=>$q->whereIn('audience',['ALL','TEACHERS'])->orWhere('created_by',$user->id));
        } elseif($role==='STUDENT') {
            $query->whereIn('audience',['ALL','STUDENTS'])->where(fn($q)=>$q->whereNull('classroom_id')->orWhereIn('classroom_id',function($sub)use($org,$user){
                $sub->select('classroom_id')->from('student_enrollments')->where('organization_id',$org->id)
                    ->where('student_id',$user->id)->where('status','ACTIVE');
            }));
        } elseif($role==='PARENT') {
            $query->whereIn('audience',['ALL','PARENTS'])->where(fn($q)=>$q->whereNull('classroom_id')->orWhereIn('classroom_id',function($sub)use($org,$user){
                $sub->select('se.classroom_id')->from('student_enrollments as se')
                    ->join('student_guardians as sg','sg.student_id','=','se.student_id')
                    ->where('se.organization_id',$org->id)->where('sg.organization_id',$org->id)
                    ->where('sg.guardian_id',$user->id)->where('sg.status','ACTIVE')->where('se.status','ACTIVE');
            }));
        } else {
            $query->whereIn('audience',['ALL',$audience]);
        }

        $item=$query->findOrFail($id);
        AnnouncementRead::updateOrCreate(['announcement_id'=>$item->id,'user_id'=>$user->id],['read_at'=>now()]);
        return back()->with('success','Announcement marked as read.');
    }

    private function authorizeTeacher(Request $request,int $org,array $data,?int $creator=null): void
    {
        if(!$request->user()->hasOrganizationRole($org,['TEACHER'])) return;
        abort_unless((int)($creator??$request->user()->id)===(int)$request->user()->id,403);
        abort_unless(!empty($data['classroom_id']) && in_array($data['audience']??'STUDENTS',['STUDENTS','PARENTS'],true),403);
        abort_unless(TeacherAssignment::where('organization_id',$org)->where('teacher_id',$request->user()->id)->where('classroom_id',$data['classroom_id'])->where('status','ACTIVE')->exists(),403);
    }

    private function rules(int $org,bool $partial=false): array
    {
        $req=$partial?'sometimes|required':'required';
        return ['title'=>[$req,'string','max:180'],'body'=>[$req,'string','max:50000'],'audience'=>['sometimes',Rule::in(['ALL','STUDENTS','TEACHERS','PARENTS','OWNER','ADMIN'])],
            'classroom_id'=>['sometimes','nullable','integer',Rule::exists('classrooms','id')->where('organization_id',$org)],'status'=>['sometimes',Rule::in(['DRAFT','PUBLISHED','ARCHIVED'])],
            'published_at'=>['sometimes','nullable','date'],'expires_at'=>['sometimes','nullable','date']];
    }
}
