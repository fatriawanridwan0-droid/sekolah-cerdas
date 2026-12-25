<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FamilyController extends Controller
{
    // AJAX: GET /admin/families/lookup?no_kk=...
    public function lookup(Request $request)
    {
        $noKk = trim((string) $request->query('no_kk', ''));
        if ($noKk === '') {
            return response()->json(['found' => false, 'message' => 'No. KK kosong.']);
        }

        $family = DB::table('families')->where('no_kk', $noKk)->first();
        if (! $family) {
            return response()->json(['found' => false, 'no_kk' => $noKk]);
        }

        $members = DB::table('family_members as fm')
            ->join('users as u', 'u.id', '=', 'fm.user_id')
            ->where('fm.family_id', $family->id)
            ->where('fm.is_active', 1)
            ->select('fm.user_id', 'fm.relation', 'u.identifier', 'u.full_name', 'u.role')
            ->orderByRaw("FIELD(fm.relation, 'kepala_keluarga','suami','istri','anak','wali','lainnya')")
            ->get();

        return response()->json(['found' => true, 'family' => $family, 'members' => $members]);
    }

    // POST /admin/families/{id} -> koreksi data KK (beraudit)
    public function update(Request $request, $id)
    {
        $family = DB::table('families')->where('id', (int) $id)->first();
        if (! $family) {
            return response()->json(['ok' => false, 'message' => 'Keluarga tidak ditemukan.'], 404);
        }
        $data = $request->validate([
            'no_kk' => ['required', 'string', 'min:16', 'max:20', 'regex:/^[0-9]+$/'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'rt' => ['nullable', 'string', 'max:10'],
            'rw' => ['nullable', 'string', 'max:10'],
            'kelurahan' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kabupaten_kota' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
        ]);
        try {
            DB::table('families')->where('id', $family->id)->update($data + ['updated_at' => now()]);
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->getCode() === '23000') {
                return response()->json(['ok' => false, 'message' => 'No. KK sudah dipakai keluarga lain.'], 422);
            }
            throw $e;
        }
        Audit::log($request, 'admin.family_updated', 'family', $family->id, $data);
        return response()->json(['ok' => true, 'family' => DB::table('families')->where('id', $family->id)->first()]);
    }
}
