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
    private const BACKGROUND_LEVELS = ['PAUD', 'TK', 'SD', 'SMP', 'SMA', 'SMK'];

    public function index()
    {
        $sekolah = DB::table('sekolah')->latest()->paginate(10);
        return view('admin.sekolah.index', compact('sekolah'));
    }

    private const LEVELS = ['PAUD', 'TK', 'SD', 'SMP', 'SMA', 'SMK'];
    private const DISPLAY_TARGETS = ['siswa' => 'Siswa', 'guru_staf' => 'Guru / Staf', 'semua' => 'Semua (Siswa & Guru/Staf)'];

    public function create()
    {
        return view('admin.sekolah.form', [
            'sekolah' => null,
            'levelContents' => collect(),
            'schoolLevels' => self::LEVELS,
            'displayTargets' => self::DISPLAY_TARGETS,
        ]);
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
            'background' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp|max:4096',
            'kop_surat_besar_levels' => 'nullable|array',
            'kop_surat_besar_levels.*' => ['string', Rule::in(self::BACKGROUND_LEVELS)],
            'kop_surat_kecil_levels' => 'nullable|array',
            'kop_surat_kecil_levels.*' => ['string', Rule::in(self::BACKGROUND_LEVELS)],
            'icon_levels' => 'nullable|array',
            'icon_levels.*' => ['string', Rule::in(self::BACKGROUND_LEVELS)],
            'vancion_levels' => 'nullable|array',
            'vancion_levels.*' => ['string', Rule::in(self::BACKGROUND_LEVELS)],
            'background_levels' => 'nullable|array',
            'background_levels.*' => ['string', Rule::in(self::BACKGROUND_LEVELS)],
            'debug_mode' => 'nullable|boolean',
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
        $insert += $this->mediaPayload($request, null);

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
        return view('admin.sekolah.form', compact('sekolah') + [
            'levelContents' => DB::table('school_level_contents')->where('sekolah_id', $sekolah->id)->orderBy('level_code')->orderBy('id')->get(),
            'schoolLevels' => self::LEVELS,
            'displayTargets' => self::DISPLAY_TARGETS,
        ]);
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
            'background' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp|max:4096',
            'kop_surat_besar_levels' => 'nullable|array',
            'kop_surat_besar_levels.*' => ['string', Rule::in(self::BACKGROUND_LEVELS)],
            'kop_surat_kecil_levels' => 'nullable|array',
            'kop_surat_kecil_levels.*' => ['string', Rule::in(self::BACKGROUND_LEVELS)],
            'icon_levels' => 'nullable|array',
            'icon_levels.*' => ['string', Rule::in(self::BACKGROUND_LEVELS)],
            'vancion_levels' => 'nullable|array',
            'vancion_levels.*' => ['string', Rule::in(self::BACKGROUND_LEVELS)],
            'background_levels' => 'nullable|array',
            'background_levels.*' => ['string', Rule::in(self::BACKGROUND_LEVELS)],
            'debug_mode' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $updates = [
            'nama_sekolah' => $validated['nama_sekolah'],
            'nomor_induk' => $validated['nomor_induk'],
            'lokasi' => $validated['lokasi'] ?? null,
            'tipe_sekolah' => $validated['tipe_sekolah'],
            'is_active' => $request->boolean('is_active', $existing->is_active),
        ];
        $updates += $this->mediaPayload($request, $existing);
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

    /** Tambah gambar/data untuk satu level sekolah (pilihan level & target tampilan masing-masing 1). */
    public function storeLevelContent(Request $request, $id)
    {
        $sekolah = DB::table('sekolah')->find((int) $id);
        abort_if(! $sekolah, 404, 'Data sekolah tidak ditemukan.');

        $validated = $request->validate([
            'level_code' => ['required', Rule::in(self::LEVELS)],
            'display_target' => ['required', Rule::in(array_keys(self::DISPLAY_TARGETS))],
            'level_image' => 'required|file|mimes:jpg,jpeg,png,gif,webp|max:4096',
            'level_title' => 'nullable|string|max:150',
            'level_body' => 'nullable|string|max:1000',
        ]);

        $path = UploadImage::store($request->file('level_image'), 'level_' . strtolower($validated['level_code']), 'sekolah_media', 1600);
        abort_if(! $path, 500, 'Gambar gagal diproses.');

        DB::table('school_level_contents')->insert([
            'sekolah_id' => $sekolah->id,
            'level_code' => $validated['level_code'],
            'display_target' => $validated['display_target'],
            'image_path' => $path,
            'title' => $validated['level_title'] ?? null,
            'body' => $validated['level_body'] ?? null,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Audit::log($request, 'admin.school_level_content_created', 'sekolah', $sekolah->id, [
            'level_code' => $validated['level_code'],
            'display_target' => $validated['display_target'],
        ]);

        return redirect()->route('admin.sekolah.edit', $sekolah->id)->with('flash', ['type' => 'success', 'message' => 'Konten level ' . $validated['level_code'] . ' berhasil ditambahkan.']);
    }

    public function toggleLevelContent(Request $request, $id)
    {
        $row = DB::table('school_level_contents')->find((int) $id);
        abort_if(! $row, 404);
        DB::table('school_level_contents')->where('id', $row->id)->update([
            'is_active' => $row->is_active ? 0 : 1,
            'updated_at' => now(),
        ]);
        return redirect()->route('admin.sekolah.edit', $row->sekolah_id)->with('flash', ['type' => 'success', 'message' => 'Status konten level diperbarui.']);
    }

    public function destroyLevelContent(Request $request, $id)
    {
        $row = DB::table('school_level_contents')->find((int) $id);
        abort_if(! $row, 404);
        DB::table('school_level_contents')->where('id', $row->id)->delete();
        Audit::log($request, 'admin.school_level_content_deleted', 'sekolah', $row->sekolah_id, ['level_code' => $row->level_code]);
        return redirect()->route('admin.sekolah.edit', $row->sekolah_id)->with('flash', ['type' => 'success', 'message' => 'Konten level dihapus.']);
    }

    /** Siapkan semua field gambar + level background + debug on/off. */
    private function mediaPayload(Request $request, ?object $existing): array
    {
        $out = [];
        foreach (['kop_surat_besar', 'kop_surat_kecil', 'icon', 'vancion'] as $field) {
            $out[$field] = $request->hasFile($field)
                ? (UploadImage::store($request->file($field), $field) ?: ($existing->{$field} ?? null))
                : ($existing->{$field} ?? null);

            $levelsField = $field . '_levels';
            $levels = array_map('strtoupper', (array) $request->input($levelsField, []));
            $out[$levelsField] = implode(',', array_values(array_intersect(self::BACKGROUND_LEVELS, $levels))) ?: null;
        }

        $out['background_path'] = $request->hasFile('background')
            ? (UploadImage::store($request->file('background'), 'background', 'sekolah_media', 1920) ?: ($existing->background_path ?? null))
            : ($existing->background_path ?? null);

        if ($request->has('background_levels')) {
            $levels = array_map('strtoupper', (array) $request->input('background_levels', []));
            $out['background_levels'] = implode(',', array_values(array_intersect(self::BACKGROUND_LEVELS, $levels)));
        } else {
            $out['background_levels'] = null;
        }

        $out['debug_mode'] = $request->boolean('debug_mode', false);

        return $out;
    }
}