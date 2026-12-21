<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\UniqueCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Profesi = jenis pekerjaan (pencatatan). Tidak memberi hak akses; hak akses lewat Role.
 * Menambah profesi tidak membuat akun baru.
 */
class ProfessionController extends Controller
{
    public function index()
    {
        $professions = DB::table('professions as p')
            ->leftJoin('user_professions as up', function ($j) {
                $j->on('up.profession_id', '=', 'p.id')->where('up.is_active', 1);
            })
            ->groupBy('p.id')
            ->select('p.*', DB::raw('COUNT(up.id) as user_count'))
            ->orderBy('p.name')->get();

        return view('admin.professions.index', compact('professions'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);
        if (DB::table('professions')->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])->exists()) {
            return redirect('/admin/professions')->with('flash', ['type' => 'warning', 'message' => 'Nama profesi sudah ada.']);
        }
        $id = DB::table('professions')->insertGetId([
            'code' => UniqueCode::make('professions', $data['name'], 'profesi'),
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_system' => 0,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Audit::log($request, 'admin.profession_created', 'profession', $id, ['name' => $data['name']]);

        return redirect('/admin/professions')->with('flash', ['type' => 'success', 'message' => 'Profesi berhasil ditambahkan.']);
    }

    public function edit($id)
    {
        $profession = DB::table('professions')->where('id', (int) $id)->first();
        if (! $profession) {
            return redirect('/admin/professions')->with('flash', ['type' => 'danger', 'message' => 'Profesi tidak ditemukan.']);
        }

        return view('admin.professions.edit', compact('profession'));
    }

    public function update(Request $request, $id)
    {
        $id = (int) $id;
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);
        $profession = DB::table('professions')->where('id', $id)->first();
        if (! $profession) {
            return redirect('/admin/professions')->with('flash', ['type' => 'danger', 'message' => 'Profesi tidak ditemukan.']);
        }
        $dup = DB::table('professions')->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])->where('id', '<>', $id)->exists();
        if ($dup) {
            return redirect("/admin/professions/{$id}/edit")->with('flash', ['type' => 'warning', 'message' => 'Nama profesi sudah dipakai profesi lain.']);
        }
        $active = $request->boolean('is_active');
        DB::table('professions')->where('id', $id)->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_active' => $active ? 1 : 0,
            'updated_at' => now(),
        ]);
        Audit::log($request, 'admin.profession_updated', 'profession', $id, ['name' => $data['name'], 'is_active' => $active]);

        return redirect('/admin/professions')->with('flash', ['type' => 'success', 'message' => 'Profesi berhasil diperbarui.']);
    }

    public function destroy(Request $request, $id)
    {
        $id = (int) $id;
        $profession = DB::table('professions')->where('id', $id)->first();
        if (! $profession) {
            return redirect('/admin/professions')->with('flash', ['type' => 'danger', 'message' => 'Profesi tidak ditemukan.']);
        }
        if ($profession->is_system) {
            return redirect('/admin/professions')->with('flash', ['type' => 'warning', 'message' => 'Profesi bawaan tidak dapat dihapus. Nonaktifkan saja bila tidak dipakai.']);
        }
        if (DB::table('user_professions')->where('profession_id', $id)->exists()) {
            return redirect('/admin/professions')->with('flash', ['type' => 'warning', 'message' => 'Profesi masih tercatat pada pengguna (termasuk riwayat). Nonaktifkan saja.']);
        }
        DB::table('professions')->where('id', $id)->delete();
        Audit::log($request, 'admin.profession_deleted', 'profession', $id, ['name' => $profession->name]);

        return redirect('/admin/professions')->with('flash', ['type' => 'success', 'message' => 'Profesi berhasil dihapus.']);
    }
}
