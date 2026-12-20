<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Services\StudentReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function student($id)
    {
        $data = StudentReport::data((int) $id);
        if (! $data['student']) {
            return redirect('/admin/users')->with('flash', ['type' => 'danger', 'message' => 'Siswa tidak ditemukan.']);
        }
        return view('reports.student-report', $data + ['backUrl' => '/admin/users', 'pdfUrl' => "/admin/users/{$id}/report/pdf"]);
    }

    public function studentPdf($id)
    {
        $data = StudentReport::data((int) $id);
        if (! $data['student']) {
            return redirect('/admin/users')->with('flash', ['type' => 'danger', 'message' => 'Siswa tidak ditemukan.']);
        }
        $pdf = Pdf::loadView('reports.student-report-pdf', $data + [
            'generatedAt' => now(),
            'portalUrl' => config('app.url'),
        ])->setPaper('a4');
        return $pdf->stream('rapor-'.$data['student']->identifier.'.pdf');
    }

    public function index()
    {
        $attendance = DB::table('attendance_records as ar')
            ->join('attendance_sessions as s', 's.id', '=', 'ar.session_id')
            ->whereBetween('s.attendance_date', [now()->subDays(30)->toDateString(), now()->toDateString()])
            ->groupBy('ar.status')
            ->select('ar.status', DB::raw('COUNT(*) as total'))
            ->get();
        $grades = DB::table('grades as g')
            ->join('classes as c', 'c.id', '=', 'g.class_id')
            ->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('subjects as s', 's.id', '=', 'g.subject_id')
            ->where('g.recorded_at', '>=', now()->subDays(90)->toDateString())
            ->groupBy('l.code', 's.id', 's.name')
            ->select('l.code as level_code', 's.name as subject_name',
                DB::raw('ROUND(AVG(g.score/g.max_score*100),1) as average_score'),
                DB::raw('COUNT(*) as total_scores'))
            ->orderBy('l.code')->orderBy('s.name')->get();
        return view('admin.reports', compact('attendance', 'grades'));
    }
}


