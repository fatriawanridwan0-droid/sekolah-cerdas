<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\ProfessionNumberService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfessionController extends Controller
{
    public function index(ProfessionNumberService $numbers)
    {
        $professions = DB::table('professions as p')
            ->select('p.*')
            ->selectSub(fn ($q) => $q->from('user_professions as up')->whereColumn('up.profession_id', 'p.id')->selectRaw('COUNT(*)'), 'user_count')
            ->orderBy('p.name')->get();
        foreach ($professions as $p) {
            $p->example_id = $numbers->formatExample($p);
        }
        return view('admin.professions.index', compact('professions'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9_]+$/'],
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'account_type_id' => ['nullable', 'integer', 'exists:account_types,id'],
            'form_kind' => ['required', 'in:pegawai,siswa,orang_tua'],
            'id_prefix' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9]*$/'],
            'id_digits' => ['required', 'integer', 'min:1', 'max:12'],
            'id_next' => ['required', 'integer', 'min:1'],
            'id_reset_yearly' => ['nullable', 'boolean'],
        ]);
        try {
            $id = DB::table('professions')->insertGetId([
                'code' => $data['code'], 'name' => $data['name'], 'is_active' => 1,
                'account_type_id' => $data['account_type_id'] ?? null,
                'form_kind' => $data['form_kind'],
                'id_prefix' => strtoupper((string) ($data['id_prefix'] ?? '')),
                'id_digits' => $data['id_digits'],
                'id_next' => $data['id_next'],
                'id_reset_yearly' => $request->boolean('id_reset_yearly') ? 1 : 0,
                'created_at' => now(), 'updated_at' => now(),
            ]);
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
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'account_type_id' => ['nullable', 'integer', 'exists:account_types,id'],
            'form_kind' => ['required', 'in:pegawai,siswa,orang_tua'],
            'id_prefix' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9]*$/'],
            'id_digits' => ['required', 'integer', 'min:1', 'max:12'],
            'id_reset_yearly' => ['nullable', 'boolean'],
        ]);
        DB::table('professions')->where('id', $profession->id)->update([
            'name' => $data['name'], 'is_active' => $request->boolean('is_active') ? 1 : 0,
            'account_type_id' => $data['account_type_id'] ?? null,
            'form_kind' => $data['form_kind'],
            'id_prefix' => strtoupper((string) ($data['id_prefix'] ?? '')),
            'id_digits' => $data['id_digits'],
            'id_reset_yearly' => $request->boolean('id_reset_yearly') ? 1 : 0,
            'updated_at' => now(),
        ]);
        Audit::log($request, 'admin.profession_updated', 'profession', $profession->id, $data + ['is_active' => $request->boolean('is_active')]);
        return redirect('/admin/professions')->with('flash', ['type' => 'success', 'message' => 'Profesi berhasil diperbarui.']);
    }

    // POST /admin/professions/{id}/number -> tombol -1 / +1
    public function adjustNumber(Request $request, $id, ProfessionNumberService $numbers)
    {
        $profession = DB::table('professions')->where('id', (int) $id)->first();
        if (! $profession) {
            return redirect('/admin/professions')->with('flash', ['type' => 'danger', 'message' => 'Profesi tidak ditemukan.']);
        }
        $delta = (int) $request->input('delta');
        if (! in_array($delta, [-1, 1], true)) {
            return redirect('/admin/professions')->with('flash', ['type' => 'danger', 'message' => 'Arah penyesuaian tidak valid.']);
        }
        $used = (int) DB::table('user_professions')->where('profession_id', $profession->id)->count();
        $next = (int) $profession->id_next + $delta;
        if ($next < 1) {
            return redirect('/admin/professions')->with('flash', ['type' => 'warning', 'message' => 'Nomor berikutnya tidak boleh kurang dari 1.']);
        }
        if ($next <= $used) {
            return redirect('/admin/professions')->with('flash', ['type' => 'warning', 'message' => "Nomor berikutnya tidak boleh kurang dari atau sama dengan jumlah terpakai ($used)."]);
        }
        $year = $profession->id_reset_yearly ? (int) date('Y') : ($profession->id_year ? (int) $profession->id_year : null);
        $candidate = (string) ($profession->id_prefix ?? '').($profession->id_reset_yearly ? (int) date('Y') : '').str_pad((string) $next, (int) ($profession->id_digits ?: 3), '0', STR_PAD_LEFT);
        if (DB::table('users')->where('identifier', $candidate)->exists()) {
            return redirect('/admin/professions')->with('flash', ['type' => 'warning', 'message' => "Nomor $candidate sudah dipakai akun lain."]);
        }
        DB::table('professions')->where('id', $profession->id)->update([
            'id_next' => $next, 'id_year' => $year, 'updated_at' => now(),
        ]);
        Audit::log($request, 'admin.profession_number_adjusted', 'profession', $profession->id, ['delta' => $delta, 'id_next' => $next]);
        return redirect('/admin/professions')->with('flash', ['type' => 'success', 'message' => 'Nomor berikutnya disesuaikan ke '.$numbers->formatExample((object) array_merge((array) $profession, ['id_next' => $next])).'.']);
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
