<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountTypeController extends Controller
{
    public function index()
    {
        $accountTypes = DB::table('account_types as a')
            ->select('a.*')
            ->selectSub(fn ($q) => $q->from('user_account_types as ua')->whereColumn('ua.account_type_id', 'a.id')->selectRaw('COUNT(*)'), 'user_count')
            ->orderBy('a.name')->get();
        return view('admin.account-types.index', compact('accountTypes'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9_]+$/'],
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);
        try {
            $id = DB::table('account_types')->insertGetId([
                'code' => $data['code'], 'name' => $data['name'], 'description' => $data['description'] ?? null,
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return redirect('/admin/account-types')->with('flash', ['type' => 'warning', 'message' => 'Kode account type sudah digunakan.']);
            }
            throw $e;
        }
        Audit::log($request, 'admin.account_type_created', 'account_type', $id, ['code' => $data['code']]);
        return redirect('/admin/account-types')->with('flash', ['type' => 'success', 'message' => 'Account type berhasil ditambahkan.']);
    }

    public function update(Request $request, $id)
    {
        $accountType = DB::table('account_types')->where('id', (int) $id)->first();
        if (! $accountType) {
            return redirect('/admin/account-types')->with('flash', ['type' => 'danger', 'message' => 'Account type tidak ditemukan.']);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);
        DB::table('account_types')->where('id', $accountType->id)->update([
            'name' => $data['name'], 'description' => $data['description'] ?? null,
        ]);
        Audit::log($request, 'admin.account_type_updated', 'account_type', $accountType->id, ['name' => $data['name']]);
        return redirect('/admin/account-types')->with('flash', ['type' => 'success', 'message' => 'Account type berhasil diperbarui.']);
    }

    public function destroy(Request $request, $id)
    {
        $accountType = DB::table('account_types')->where('id', (int) $id)->first();
        if (! $accountType) {
            return redirect('/admin/account-types')->with('flash', ['type' => 'danger', 'message' => 'Account type tidak ditemukan.']);
        }
        if (DB::table('user_account_types')->where('account_type_id', $accountType->id)->exists()) {
            return redirect('/admin/account-types')->with('flash', ['type' => 'warning', 'message' => 'Account type masih dipakai akun dan tidak dapat dihapus.']);
        }
        DB::table('account_types')->where('id', $accountType->id)->delete();
        Audit::log($request, 'admin.account_type_deleted', 'account_type', $accountType->id, ['code' => $accountType->code]);
        return redirect('/admin/account-types')->with('flash', ['type' => 'success', 'message' => 'Account type berhasil dihapus.']);
    }
}
