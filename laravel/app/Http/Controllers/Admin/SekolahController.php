<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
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
        return view('admin.sekolah.form');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_sekolah' => 'required|string|max:255',
            'nomor_induk' => 'required|string|max:50|unique:sekolah,nomor_induk',
            'lokasi' => 'nullable|string',
            'tipe_sekolah' => 'required|string|max:100',
            'kop_surat_besar' => 'nullable|string',
            'kop_surat_kecil' => 'nullable|string',
            'icon' => 'nullable|string',
            'vancion' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $id = DB::table('sekolah')->insertGetId([
            'nama_sekolah' => $validated['nama_sekolah'],
            'nomor_induk' => $validated['nomor_induk'],
            'lokasi' => $validated['lokasi'] ?? null,
            'tipe_sekolah' => $validated['tipe_sekolah'],
            'kop_surat_besar' => $validated['kop_surat_besar'] ?? null,
            'kop_surat_kecil' => $validated['kop_surat_kecil'] ?? null,
            'icon' => $validated['icon'] ?? null,
            'vancion' => $validated['vancion'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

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
        if (! DB::table('sekolah')->where('id', $id)->exists()) {
            abort(404, 'Data sekolah tidak ditemukan.');
        }

        $validated = $request->validate([
            'nama_sekolah' => 'required|string|max:255',
            'nomor_induk' => ['required', 'string', 'max:50', Rule::unique('sekolah', 'nomor_induk')->ignore($id)],
            'lokasi' => 'nullable|string',
            'tipe_sekolah' => 'required|string|max:100',
            'kop_surat_besar' => 'nullable|string',
            'kop_surat_kecil' => 'nullable|string',
            'icon' => 'nullable|string',
            'vancion' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        DB::table('sekolah')->where('id', $id)->update([
            'nama_sekolah' => $validated['nama_sekolah'],
            'nomor_induk' => $validated['nomor_induk'],
            'lokasi' => $validated['lokasi'] ?? null,
            'tipe_sekolah' => $validated['tipe_sekolah'],
            'kop_surat_besar' => $validated['kop_surat_besar'] ?? null,
            'kop_surat_kecil' => $validated['kop_surat_kecil'] ?? null,
            'icon' => $validated['icon'] ?? null,
            'vancion' => $validated['vancion'] ?? null,
            'is_active' => $request->boolean('is_active', false),
            'updated_at' => now(),
        ]);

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