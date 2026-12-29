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
}
