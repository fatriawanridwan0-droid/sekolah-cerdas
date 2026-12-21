<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfessionController extends Controller
{
    public function index()
    {
        $professions = DB::table('professions as p')
            ->select('p.*')
            ->selectSub(fn ($q) => $q->from('user_professions as up')->whereColumn('up.profession_id', 'p.id')->selectRaw('COUNT(*)'), 'user_count')
            ->orderBy('p.name')->get();
        return view('admin.professions.index', compact('professions'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9_]+$/'],
            'name' => ['required', 'string', 'min:3', 'max:100'],
        ]);
        try {
            $id = DB::table('professions')->insertGetId(['code' => $data['code'], 'name' => $data['name'], 'is_active' => 1]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return redirect('/admin/professions')->with('flash', ['type' => 'warning', 'message' => 'Kode profesi sudah digunakan.']);
            }
            throw $e;
        }
        Audit::log($request, 'admin.profession_created', 'profession', $id, ['code' => $data['code']]);
        return redirect('/admin/professions')->with('flash', ['type' => 'success', 'message' => 'Profesi berhasil ditambahkan.']);
    }

    public function update(Request $request, $id)
    {
        $profession = DB::table('professions')->where('id', (int) $id)->first();
        if (! $profession) {
            return redirect('/admin/professions')->with('flash', ['type' => 'danger', 'message' => 'Profesi tidak ditemukan.']);
        }
        $data = $request->validate(['name' => ['required', 'string', 'min:3', 'max:100']]);
        DB::table('professions')->where('id', $profession->id)->update([
            'name' => $data['name'], 'is_active' => $request->boolean('is_active') ? 1 : 0,
        ]);
        Audit::log($request, 'admin.profession_updated', 'profession', $profession->id, ['name' => $data['name'], 'is_active' => $request->boolean('is_active')]);
        return redirect('/admin/professions')->with('flash', ['type' => 'success', 'message' => 'Profesi berhasil diperbarui.']);
    }

    public function destroy(Request $request, $id)
    {
        $profession = DB::table('professions')->where('id', (int) $id)->first();
        if (! $profession) {
            return redirect('/admin/professions')->with('flash', ['type' => 'danger', 'message' => 'Profesi tidak ditemukan.']);
        }
        if (DB::table('user_professions')->where('profession_id', $profession->id)->exists()) {
            return redirect('/admin/professions')->with('flash', ['type' => 'warning', 'message' => 'Profesi masih dipakai akun. Nonaktifkan saja bila tidak dipakai lagi.']);
        }
        DB::table('professions')->where('id', $profession->id)->delete();
        Audit::log($request, 'admin.profession_deleted', 'profession', $profession->id, ['code' => $profession->code]);
        return redirect('/admin/professions')->with('flash', ['type' => 'success', 'message' => 'Profesi berhasil dihapus.']);
    }
}
