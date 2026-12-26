<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Csv;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashController extends Controller
{
    private function isBendahara($user): bool
    {
        return DB::table('class_student_roles')->where('student_user_id', $user->id)->where('class_id', $user->class_id)->where('role_type', 'bendahara')->where('status', 'active')->exists();
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $isBendahara = $this->isBendahara($user);
        $plans = DB::table('cash_fee_plans as p')
            ->join('users as u', 'u.id', '=', 'p.created_by')
            ->where('p.class_id', $user->class_id)
            ->when(!$isBendahara, fn($q) => $q->where('p.status', 'approved'))
            ->select('p.*', 'u.full_name as creator_name')
            ->orderByDesc('p.created_at')->limit(100)->get();
        $planIds = $plans->pluck('id')->all();
        $charges = empty($planIds) ? collect() : DB::table('cash_fee_charges')->whereIn('plan_id', $planIds)->get();
        $myCharges = $charges->where('student_id', $user->id)->keyBy('plan_id');
        $students = $isBendahara ? DB::table('users')->where('role','student')->where('class_id',$user->class_id)->where('is_active',1)->orderBy('full_name')->get(['id','full_name','identifier']) : collect();
        $allChargesByPlan = $charges->groupBy('plan_id');
        return view('student.cash', compact('plans','myCharges','isBendahara','students','allChargesByPlan'));
    }

    public function storePlan(Request $request)
    {
        $user = $request->user();
        if (!$this->isBendahara($user)) abort(403, 'Khusus bendahara kelas.');
        $data = $request->validate([
            'title' => ['required','string','max:180'],
            'description' => ['nullable','string','max:2000'],
            'amount' => ['required','numeric','min:0'],
            'due_date' => ['nullable','date'],
        ]);
        $classId = (int)$user->class_id;
        $planId = DB::transaction(function () use ($data,$user,$classId) {
            $planId = DB::table('cash_fee_plans')->insertGetId([
                'class_id'=>$classId,'created_by'=>$user->id,'title'=>$data['title'],'description'=>$data['description'] ?? null,
                'amount'=>$data['amount'],'due_date'=>$data['due_date'] ?? null,'status'=>'pending_approval',
                'created_at'=>now(),'updated_at'=>now(),
            ]);
            $students = DB::table('users')->where('role','student')->where('class_id',$classId)->where('is_active',1)->pluck('id');
            foreach ($students as $sid) {
                DB::table('cash_fee_charges')->insertOrIgnore([
                    'plan_id'=>$planId,'student_id'=>$sid,'amount'=>$data['amount'],'status'=>'unpaid','created_at'=>now(),'updated_at'=>now(),
                ]);
            }
            return $planId;
        });

        $teacherIds = DB::table('teaching_assignments')->where('class_id',$classId)->pluck('teacher_id')->all();
        Notify::sendMany($teacherIds, 'Rancangan kas menunggu persetujuan', $user->full_name.' membuat rancangan kas "'.$data['title'].'" untuk kelas.', '/teacher/cash-approvals', 'cash_approval', ['plan_id'=>$planId,'class_id'=>$classId]);
        Audit::log($request,'student.cash_plan_created','cash_fee_plan',$planId,['classId'=>$classId,'amount'=>$data['amount']]);
        return back()->with('flash',['type'=>'success','message'=>'Rancangan kas dikirim untuk persetujuan wali kelas/guru.']);
    }

    public function export(Request $request)
    {
        $user = $request->user();
        $isBendahara = $this->isBendahara($user);
        $plans = DB::table('cash_fee_plans as p')
            ->join('users as u', 'u.id', '=', 'p.created_by')
            ->where('p.class_id', $user->class_id)
            ->when(!$isBendahara, fn($q) => $q->where('p.status', 'approved'))
            ->select('p.*', 'u.full_name as creator_name')
            ->orderByDesc('p.created_at')->get();
        $planIds = $plans->pluck('id')->all();
        $charges = empty($planIds) ? collect() : DB::table('cash_fee_charges as c')
            ->join('users as s','s.id','=','c.student_id')
            ->whereIn('c.plan_id',$planIds)
            ->select('c.*','s.full_name as student_name','s.identifier as student_identifier')
            ->get()->groupBy('plan_id');

        $rows = [];
        foreach ($plans as $p) {
            foreach (($charges[$p->id] ?? collect()) as $c) {
                if (!$isBendahara && (int)$c->student_id !== (int)$user->id) continue;
                $rows[] = [
                    $p->title,
                    $p->status,
                    $p->amount,
                    $p->due_date ?? '',
                    $c->student_name,
                    $c->student_identifier,
                    $c->status,
                    $c->paid_at ?? '',
                    $c->note ?? '',
                ];
            }
        }
        return Csv::response('rekap-kas-kelas.csv', ['Tagihan','Status Tagihan','Nominal','Jatuh Tempo','Nama Siswa','Nomor Induk','Status Bayar','Tanggal Bayar','Catatan'], $rows);
    }

    public function markPaid(Request $request, $chargeId)
    {
        $user = $request->user();
        if (!$this->isBendahara($user)) abort(403, 'Khusus bendahara kelas.');
        $charge = DB::table('cash_fee_charges as c')->join('cash_fee_plans as p','p.id','=','c.plan_id')
            ->where('c.id',(int)$chargeId)->where('p.class_id',$user->class_id)->select('c.*','p.status as plan_status')->first();
        if (!$charge) abort(404);
        if ($charge->plan_status !== 'approved') return back()->with('flash',['type'=>'warning','message'=>'Tagihan belum disetujui wali kelas.']);
        DB::table('cash_fee_charges')->where('id',$charge->id)->update(['status'=>'paid','paid_at'=>now(),'confirmed_by'=>$user->id,'note'=>$request->input('note'),'updated_at'=>now()]);
        Notify::send((int)$charge->student_id,'Pembayaran kas dikonfirmasi','Pembayaran kas Anda telah dikonfirmasi bendahara.','/student/cash','cash_paid',['charge_id'=>$charge->id]);
        Audit::log($request,'student.cash_mark_paid','cash_fee_charge',$charge->id,[]);
        return back()->with('flash',['type'=>'success','message'=>'Status pembayaran diperbarui (lunas).']);
    }

    public function markUnpaid(Request $request, $chargeId)
    {
        $user = $request->user();
        if (!$this->isBendahara($user)) abort(403, 'Khusus bendahara kelas.');
        $charge = DB::table('cash_fee_charges as c')->join('cash_fee_plans as p','p.id','=','c.plan_id')
            ->where('c.id',(int)$chargeId)->where('p.class_id',$user->class_id)->select('c.*','p.status as plan_status')->first();
        if (!$charge) abort(404);
        DB::table('cash_fee_charges')->where('id',$charge->id)->update(['status'=>'unpaid','paid_at'=>null,'confirmed_by'=>$user->id,'note'=>$request->input('note'),'updated_at'=>now()]);
        Audit::log($request,'student.cash_mark_unpaid','cash_fee_charge',$charge->id,[]);
        return back()->with('flash',['type'=>'success','message'=>'Status pembayaran diubah menjadi belum bayar.']);
    }
}
