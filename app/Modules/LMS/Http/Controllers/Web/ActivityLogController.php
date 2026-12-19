<?php

namespace App\Modules\LMS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $org=$request->attributes->get('activeOrganization');
        $filters=$request->validate(['event'=>['nullable','in:CREATE,UPDATE,DELETE'],'subject_type'=>['nullable','string','max:255'],'actor_id'=>['nullable','integer'],'from'=>['nullable','date'],'to'=>['nullable','date','after_or_equal:from'],'per_page'=>['nullable','integer','min:1','max:100']]);
        $logs=ActivityLog::with('actor:id,name,email')->where('organization_id',$org->id)
            ->when($filters['event']??null,fn($q,$v)=>$q->where('event',$v))
            ->when($filters['subject_type']??null,fn($q,$v)=>$q->where('subject_type',$v))
            ->when($filters['actor_id']??null,fn($q,$v)=>$q->where('actor_id',$v))
            ->when($filters['from']??null,fn($q,$v)=>$q->whereDate('created_at','>=',$v))
            ->when($filters['to']??null,fn($q,$v)=>$q->whereDate('created_at','<=',$v))
            ->latest('id')->paginate($filters['per_page']??25)->withQueryString();
        return view('lms.activity-logs.index',compact('logs','filters'));
    }
}
