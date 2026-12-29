<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\UploadImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SekolahController extends Controller
{
    public function index()
    {
        $sekolah = DB::table('sekolah')->latest()->paginate(10);
        return view('admin.sekolah.index', compact('sekolah'));
    }

    public function create()
    {
        return view('admin.sekolah.form', ['sekolah' => null]);
    }

    /** Serves uploaded image files from storage/app/sekolah_media for form previews. */
    public function media(Request $request)
    {
        $filename = $request->query('file');
        if (! is_string($filename) || ! preg_match('/^[A-Za-z0-9._-]+\.(webp|png|jpe?g|gif)$/i', $filename)) {
            abort(404);
        }
        $path = storage_path('app/sekolah_media/' . $filename);
        if (! is_file($path)) {
            abort(404);
        }
        return response()->file($path, [
            'Content-Type' => mime_content_type($path) ?: 'image/webp',
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_sekolah' => 'required|string|max:255',
            'nomor_induk' => 'required|string|max:50|unique:sekolah,nomor_induk',
            'lokasi' => 'nullable|string',
            'tipe_sekolah' => 'required|string|max:100',
            'kop_surat_besar' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp|max:2048',
            'kop_surat_kecil' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp|max:2048',
            'icon' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp|max:2048',
            'vancion' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp|max:2048',
            'is_active' => 'nullable|boolean',
        ]);

        $insert = [
            'nama_sekolah' => $validated['nama_sekolah'],
            'nomor_induk' => $validated['nomor_induk'],
            'lokasi' => $validated['lokasi'] ?? null,
            'tipe_sekolah' => $validated['tipe_sekolah'],
            'is_active' => $request->boolean('is_active', true),
            'created_at' => now(),
            'updated_at' => now(),
        ];
        foreach (['kop_surat_besar', 'kop_surat_kecil', 'icon', 'vancion'] as $field) {
            $insert[$field] = $request->hasFile($field) ? (UploadImage::store($request->file($field), $field) ?: null) : null;
        }

        $id = DB::table('sekolah')->insertGetId($insert);

        Audit::log($request, 'admin.sekolah_created', 'sekolah', $id, [
            'nomor_induk' => $validated['nomor_induk'],
        ]);

        return redirect()->route('admin.sekolah')->with('flash', ['type' => 'success', 'message' => 'Sekolah berhasil ditambahkan.']);
    }

    public function edit($id)
    {
        $sekolah = DB::table('sekolah')->find((int) $id);
        if (! $sekolah) {
            abort(404, 'Data sekolah tidak ditemukan.');
        }
        return view('admin.sekolah.form', compact('sekolah'));
    }

    public function update(Request $request, $id)
    {
        $id = (int) $id;
        $existing = DB::table('sekolah')->find($id);
        if (! $existing) {
            abort(404, 'Data sekolah tidak ditemukan.');
        }

        $validated = $request->validate([
            'nama_sekolah' => 'required|string|max:255',
            'nomor_induk' => ['required', 'string', 'max:50', Rule::unique('sekolah', 'nomor_induk')->ignore($id)],
            'lokasi' => 'nullable|string',
            'tipe_sekolah' => 'required|string|max:100',
            'kop_surat_besar' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp|max:2048',
            'kop_surat_kecil' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp|max:2048',
            'icon' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp|max:2048',
            'vancion' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp|max:2048',
            'is_active' => 'nullable|boolean',
        ]);

        $updates = [
            'nama_sekolah' => $validated['nama_sekolah'],
            'nomor_induk' => $validated['nomor_induk'],
            'lokasi' => $validated['lokasi'] ?? null,
            'tipe_sekolah' => $validated['tipe_sekolah'],
            'is_active' => $request->boolean('is_active', $existing->is_active),
        ];
        foreach (['kop_surat_besar', 'kop_surat_kecil', 'icon', 'vancion'] as $field) {
            // jika tidak ada file baru, pertahankan nilai lama
            $updates[$field] = $request->hasFile($field)
                ? (UploadImage::store($request->file($field), $field) ?: null)
                : $existing->{$field};
        }
        $updates['updated_at'] = now();

        DB::table('sekolah')->where('id', $id)->update($updates);

        Audit::log($request, 'admin.sekolah_updated', 'sekolah', $id, [
            'nomor_induk' => $validated['nomor_induk'],
        ]);

        return redirect()->route('admin.sekolah')->with('flash', ['type' => 'success', 'message' => 'Sekolah berhasil diupdate.']);
    }

    public function destroy(Request $request, $id)
    {
        $id = (int) $id;
        $deleted = DB::table('sekolah')->where('id', $id)->delete();
        if (! $deleted) {
            abort(404, 'Data sekolah tidak ditemukan.');
        }

        Audit::log($request, 'admin.sekolah_deleted', 'sekolah', $id, []);

        return redirect()->route('admin.sekolah')->with('flash', ['type' => 'success', 'message' => 'Sekolah berhasil dihapus.']);
    }
}