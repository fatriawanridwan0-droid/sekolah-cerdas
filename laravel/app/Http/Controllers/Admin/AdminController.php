<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function dashboard()
    {
        $stats = [
            'students' => DB::table('users')->where('role', 'student')->where('is_active', 1)->count(),
            'teachers' => DB::table('users')->where('role', 'teacher')->where('is_active', 1)->count(),
            'classes' => DB::table('classes')->count(),
            'assignments' => DB::table('assignments')->where('is_published', 1)->count(),
            'attendance_today' => DB::table('attendance_records as ar')
                ->join('attendance_sessions as s', 's.id', '=', 'ar.session_id')
                ->whereDate('s.attendance_date', now()->toDateString())
                ->count(),
        ];
        $recent = DB::table('audit_logs as al')
            ->leftJoin('users as u', 'u.id', '=', 'al.actor_id')
            ->select('al.event_type', 'al.created_at', 'u.full_name')
            ->orderByDesc('al.created_at')
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact('stats', 'recent'));
    }
}


