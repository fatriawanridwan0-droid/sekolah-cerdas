<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QueueSettingsController extends Controller
{
    private function guardSuperAdmin(Request $request): void
    {
        if (!Settings::isSuperAdmin($request->user())) {
            abort(403, 'Halaman ini khusus Super Admin.');
        }
    }

    public function index(Request $request)
    {
        $this->guardSuperAdmin($request);

        $settings = [
            'ocr_enabled' => Settings::bool('ocr_enabled', true),
            'ocr_bulk_enabled' => Settings::bool('ocr_bulk_enabled', true),
            'similarity_enabled' => Settings::bool('similarity_enabled', true),
        ];

        $statusFilter = (string) $request->input('status', '');
        $typeFilter = (string) $request->input('job_type', '');
        $dateFrom = (string) $request->input('date_from', '');
        $dateTo = (string) $request->input('date_to', '');

        $runsQuery = DB::table('assignment_job_runs as r')
            ->leftJoin('users as a', 'a.id', '=', 'r.actor_id')
            ->select('r.*', 'a.full_name as actor_name', 'a.identifier as actor_identifier');
        if (in_array($statusFilter, ['queued', 'processing', 'succeeded', 'failed'], true)) {
            $runsQuery->where('r.status', $statusFilter);
        }
        if ($typeFilter !== '') {
            $runsQuery->where('r.job_type', $typeFilter);
        }
        if ($dateFrom !== '') {
            $runsQuery->whereDate('r.created_at', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $runsQuery->whereDate('r.created_at', '<=', $dateTo);
        }
        $runs = $runsQuery->orderByDesc('r.id')->paginate(25)->withQueryString();

        $counts = DB::table('assignment_job_runs')
            ->selectRaw("SUM(CASE WHEN status='queued' THEN 1 ELSE 0 END) as queued_count")
            ->selectRaw("SUM(CASE WHEN status='processing' THEN 1 ELSE 0 END) as processing_count")
            ->selectRaw("SUM(CASE WHEN status='succeeded' THEN 1 ELSE 0 END) as succeeded_count")
            ->selectRaw("SUM(CASE WHEN status='failed' THEN 1 ELSE 0 END) as failed_count")
            ->first();

        $jobsInQueue = 0;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('jobs')) {
                $jobsInQueue = DB::table('jobs')->count();
            }
        } catch (\Throwable $e) {
            $jobsInQueue = 0;
        }

        return view('admin.queue-settings', compact('settings', 'runs', 'counts', 'jobsInQueue', 'statusFilter', 'typeFilter', 'dateFrom', 'dateTo'));
    }

    public function update(Request $request)
    {
        $this->guardSuperAdmin($request);
        $data = $request->validate([
            'ocr_enabled' => ['nullable', 'boolean'],
            'ocr_bulk_enabled' => ['nullable', 'boolean'],
            'similarity_enabled' => ['nullable', 'boolean'],
        ]);

        foreach (['ocr_enabled', 'ocr_bulk_enabled', 'similarity_enabled'] as $key) {
            Settings::set($key, $request->boolean($key) ? '1' : '0');
        }
        Audit::log($request, 'admin.queue_settings_updated', 'app_settings', null, [
            'ocr_enabled' => $request->boolean('ocr_enabled'),
            'ocr_bulk_enabled' => $request->boolean('ocr_bulk_enabled'),
            'similarity_enabled' => $request->boolean('similarity_enabled'),
        ]);

        return redirect('/admin/queue-settings')->with('flash', ['type' => 'success', 'message' => 'Pengaturan antrean berhasil disimpan.']);
    }

    public function retry(Request $request, $id)
    {
        $this->guardSuperAdmin($request);
        $run = DB::table('assignment_job_runs')->where('id', (int) $id)->first();
        if (! $run) {
            abort(404);
        }
        $payload = json_decode((string) ($run->payload ?? ''), true) ?: [];
        $dispatched = false;
        try {
            if ($run->job_type === 'similarity' && ! empty($run->submission_id)) {
                DB::table('assignment_job_runs')->where('id', $run->id)->update(['status' => 'queued', 'error_message' => null, 'finished_at' => null]);
                \App\Jobs\CheckSimilarityJob::dispatch((int) $run->submission_id, (int) $run->id);
                $dispatched = true;
            } elseif ($run->job_type === 'regrade' && ! empty($run->assignment_id)) {
                $keys = array_map('intval', (array) ($payload['keys'] ?? []));
                DB::table('assignment_job_runs')->where('id', $run->id)->update(['status' => 'queued', 'error_message' => null, 'finished_at' => null]);
                \App\Jobs\RegradeAssignmentJob::dispatch((int) $run->assignment_id, $keys, $run->actor_id ? (int) $run->actor_id : null, (int) $run->id);
                $dispatched = true;
            } elseif ($run->job_type === 'ocr_import' && ! empty($payload['stored_path'])) {
                DB::table('assignment_job_runs')->where('id', $run->id)->update(['status' => 'queued', 'error_message' => null, 'finished_at' => null]);
                \App\Jobs\OcrImportJob::dispatch((string) $payload['stored_path'], (string) ($payload['original_name'] ?? 'dokumen'), $run->actor_id ? (int) $run->actor_id : null, (int) $run->id);
                $dispatched = true;
            }
        } catch (\Throwable $e) {
            return redirect('/admin/queue-settings')->with('flash', ['type' => 'danger', 'message' => 'Gagal mengantrekan ulang: ' . $e->getMessage()]);
        }

        Audit::log($request, 'admin.queue_run_retried', 'assignment_job_run', $run->id, ['job_type' => $run->job_type]);
        return redirect('/admin/queue-settings')->with('flash', [
            'type' => $dispatched ? 'success' : 'warning',
            'message' => $dispatched ? 'Pekerjaan #' . $run->id . ' dimasukkan kembali ke antrean.' : 'Jenis pekerjaan ini tidak dapat diantrekan ulang otomatis.',
        ]);
    }
}
