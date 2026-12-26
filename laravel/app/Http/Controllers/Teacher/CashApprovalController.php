<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashApprovalController extends Controller
{
    public function index(Request $request)
    {
        $classIds = DB::table('teaching_assignments')->where('teacher_id', $request->user()->id)->pluck('class_id');
        $plans = DB::table('cash_fee_plans as p')
            ->join('classes as c','c.id','=','p.class_id')
            ->join('levels as l','l.id','=','c.level_id')
            ->join('users as u','u.id','=','p.created_by')
            ->whereIn('p.class_id', $classIds)
            ->select('p.*','c.name as class_name','l.code as level_code','u.full_name as creator_name')
            ->orderByRaw("FIELD(p.status,'pending_approval','draft','approved','rejected')")
            ->orderByDesc('p.created_at')->limit(100)->get();
        return view('teacher.cash-approvals', compact('plans'));
    }

    public function approve(Request $request, $id)
    {
        $plan = DB::table('cash_fee_plans')->where('id',(int)$id)->first();
        if (!$plan) abort(404);
        $teaches = DB::table('teaching_assignments')->where('teacher_id',$request->user()->id)->where('class_id',$plan->class_id)->exists();
        if (!$teaches) abort(403);
        DB::table('cash_fee_plans')->where('id',$plan->id)->update(['status'=>'approved','approved_by'=>$request->user()->id,'approved_at'=>now(),'approval_note'=>$request->input('note'),'updated_at'=>now()]);
        $studentIds = DB::table('users')->where('role','student')->where('class_id',$plan->class_id)->where('is_active',1)->pluck('id')->all();
        Notify::sendMany($studentIds, 'Tagihan kas baru: '.$plan->title, 'Tagihan kas kelas telah disetujui guru. Nominal: Rp '.number_format((float)$plan->amount,0,',','.'), '/student/cash', 'cash_approved', ['plan_id'=>$plan->id]);
        Notify::send((int)$plan->created_by, 'Rancangan kas disetujui', 'Rancangan kas "'.$plan->title.'" disetujui.', '/student/cash', 'cash_approved', ['plan_id'=>$plan->id]);
        Audit::log($request,'teacher.cash_plan_approved','cash_fee_plan',$plan->id,[]);
        return back()->with('flash',['type'=>'success','message'=>'Rancangan kas disetujui dan tagihan ditampilkan ke siswa.']);
    }

    public function reject(Request $request, $id)
    {
        $plan = DB::table('cash_fee_plans')->where('id',(int)$id)->first();
        if (!$plan) abort(404);
        $teaches = DB::table('teaching_assignments')->where('teacher_id',$request->user()->id)->where('class_id',$plan->class_id)->exists();
        if (!$teaches) abort(403);
        DB::table('cash_fee_plans')->where('id',$plan->id)->update(['status'=>'rejected','approved_by'=>$request->user()->id,'approved_at'=>now(),'approval_note'=>$request->input('note'),'updated_at'=>now()]);
        Notify::send((int)$plan->created_by, 'Rancangan kas ditolak', 'Rancangan kas "'.$plan->title.'" ditolak/perlu perbaikan.', '/student/cash', 'cash_rejected', ['plan_id'=>$plan->id]);
        Audit::log($request,'teacher.cash_plan_rejected','cash_fee_plan',$plan->id,[]);
        return back()->with('flash',['type'=>'warning','message'=>'Rancangan kas ditolak.']);
    }
}
