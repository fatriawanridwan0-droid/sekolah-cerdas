<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Support\FileOwner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class FileController extends Controller
{
    public function show(Request $request, $filename)
    {
        $filename = basename((string) $filename);
        // Semua pemilik untuk nama file ini (bukan LIMIT 1) agar konflik nama tidak salah orang.
        $owners = DB::select(
            'SELECT DISTINCT student_id, teacher_id FROM (
                SELECT sub.student_id, a.teacher_id FROM assignment_submissions sub
                JOIN assignments a ON a.id=sub.assignment_id WHERE sub.stored_file_name=?
                UNION
                SELECT v.student_id, a.teacher_id FROM assignment_submission_versions v
                JOIN assignments a ON a.id=v.assignment_id WHERE v.stored_file_name=?
            ) AS file_owner', [$filename, $filename]);
        if (! $owners) {
            abort(404);
        }
        $uniqueOwners = collect($owners)
            ->map(fn ($row) => (int) ($row->student_id ?? 0).':'.(int) ($row->teacher_id ?? 0))
            ->unique();
        if ($uniqueOwners->count() > 1) {
            // Nama file sama tetapi pemilik berbeda: jangan menebak, tolak demi keamanan.
            Log::warning('Lampiran dengan pemilik ganda ditolak: '.$filename);
            abort(403);
        }
        $owner = $owners[0];
        Gate::authorize('download', new FileOwner(
            $owner->student_id !== null ? (int) $owner->student_id : null,
            $owner->teacher_id !== null ? (int) $owner->teacher_id : null
        ));
        if (! Storage::disk('uploads')->exists($filename)) {
            abort(404);
        }
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $inlineImageMimes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
        ];
        $wantsInline = $request->boolean('inline') || $request->query('inline') === '1';
        if ($wantsInline && isset($inlineImageMimes[$ext])) {
            $path = Storage::disk('uploads')->path($filename);
            return response()->file($path, [
                'Content-Type' => $inlineImageMimes[$ext],
                'Content-Disposition' => 'inline; filename="'.addslashes($filename).'"',
            ]);
        }
        return Storage::disk('uploads')->download($filename);
    }
}
