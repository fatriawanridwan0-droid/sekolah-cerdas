<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Support\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AcademicYearController extends Controller
{
    public function index()
    {
        $years = DB::table('academic_years')->orderByDesc('starts_on')->get();
        return view('admin.academic-years', compact('years'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:4', 'max:30'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date'],
        ]);
        if ($data['ends_on'] < $data['starts_on']) {
            return redirect('/admin/academic-years')->with('flash', ['type' => 'danger', 'message' => 'Tanggal tahun ajaran tidak valid.']);
        }
        try {
            $id = DB::table('academic_years')->insertGetId([
                'name' => $data['name'], 'starts_on' => $data['starts_on'], 'ends_on' => $data['ends_on'], 'is_active' => 0,
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return redirect('/admin/academic-years')->with('flash', ['type' => 'warning', 'message' => 'Nama tahun ajaran sudah terdaftar.']);
            }
            throw $e;
        }
        Audit::log($request, 'admin.academic_year_created', 'academic_year', $id, ['name' => $data['name']]);
        return redirect('/admin/academic-years')->with('flash', ['type' => 'success', 'message' => 'Tahun ajaran berhasil ditambahkan. Aktifkan jika akan digunakan.']);
    }

    public function activate(Request $request, $id)
    {
        $id = (int) $id;
        if (! DB::table('academic_years')->where('id', $id)->exists()) {
            return redirect('/admin/academic-years')->with('flash', ['type' => 'danger', 'message' => 'Tahun ajaran tidak ditemukan.']);
        }
        DB::transaction(function () use ($id) {
            DB::table('academic_years')->update(['is_active' => 0]);
            DB::table('academic_years')->where('id', $id)->update(['is_active' => 1]);
        });
        Audit::log($request, 'admin.academic_year_activated', 'academic_year', $id);
        return redirect('/admin/academic-years')->with('flash', ['type' => 'success', 'message' => 'Tahun ajaran aktif diperbarui.']);
    }
}


