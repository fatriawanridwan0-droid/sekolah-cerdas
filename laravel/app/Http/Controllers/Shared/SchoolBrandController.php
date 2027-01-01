<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class SchoolBrandController extends Controller
{
    public function logo()
    {
        $school = DB::table('sekolah')
            ->where('is_active', 1)
            ->orderByDesc('id')
            ->first();

        $filename = basename((string) ($school->icon ?? ''));
        if (! preg_match('/^[A-Za-z0-9._-]+\.(webp|png|jpe?g|gif)$/i', $filename)) {
            abort(404);
        }

        $path = storage_path('app/sekolah_media/' . $filename);
        if (! is_file($path)) {
            abort(404);
        }

        return response()->file($path, [
            'Content-Type' => mime_content_type($path) ?: 'image/webp',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /** Favicon situs diambil dari kolom vancion yang diunggah di Pengaturan Sekolah. */
    public function favicon()
    {
        $school = DB::table('sekolah')
            ->where('is_active', 1)
            ->orderByDesc('id')
            ->first();

        $filename = basename((string) ($school->vancion ?? ''));
        if (! preg_match('/^[A-Za-z0-9._-]+\.(webp|png|jpe?g|gif)$/i', $filename)) {
            abort(404);
        }

        $path = storage_path('app/sekolah_media/' . $filename);
        if (! is_file($path)) {
            abort(404);
        }

        return response()->file($path, [
            'Content-Type' => mime_content_type($path) ?: 'image/webp',
            'Cache-Control' => 'public, max-age=600',
        ]);
    }

    /** Background untuk user siswa pada level yang diaktifkan. */
    public function background()
    {
        $school = DB::table('sekolah')
            ->where('is_active', 1)
            ->orderByDesc('id')
            ->first();

        $filename = basename((string) ($school->background_path ?? ''));
        if (! preg_match('/^[A-Za-z0-9._-]+\.(webp|png|jpe?g|gif)$/i', $filename)) {
            abort(404);
        }

        $path = storage_path('app/sekolah_media/' . $filename);
        if (! is_file($path)) {
            abort(404);
        }

        return response()->file($path, [
            'Content-Type' => mime_content_type($path) ?: 'image/webp',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
