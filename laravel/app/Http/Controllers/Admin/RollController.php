<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RollController extends Controller
{
    public function index()
    {
        $rolls = DB::table('rolls')->latest()->paginate(10);
        return view('admin.roll.index', compact('rolls'));
    }

    public function create()
    {
        return view('admin.roll.form');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $id = DB::table('rolls')->insertGetId([
            'nama' => $validated['nama'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Audit::log($request, 'admin.roll_created', 'roll', $id, ['nama' => $validated['nama']]);

        return redirect()->route('admin.roll')->with('flash', ['type' => 'success', 'message' => 'Roll berhasil ditambahkan.']);
    }

    public function edit($id)
    {
        $roll = DB::table('rolls')->find((int) $id);
        if (! $roll) {
            abort(404, 'Roll tidak ditemukan.');
        }
        return view('admin.roll.form', compact('roll'));
    }

    public function update(Request $request, $id)
    {
        $id = (int) $id;
        if (! DB::table('rolls')->where('id', $id)->exists()) {
            abort(404, 'Roll tidak ditemukan.');
        }

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        DB::table('rolls')->where('id', $id)->update([
            'nama' => $validated['nama'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'is_active' => $request->boolean('is_active', false),
            'updated_at' => now(),
        ]);

        Audit::log($request, 'admin.roll_updated', 'roll', $id, ['nama' => $validated['nama']]);

        return redirect()->route('admin.roll')->with('flash', ['type' => 'success', 'message' => 'Roll berhasil diupdate.']);
    }

    public function destroy(Request $request, $id)
    {
        $id = (int) $id;
        $deleted = DB::table('rolls')->where('id', $id)->delete();
        if (! $deleted) {
            abort(404, 'Roll tidak ditemukan.');
        }

        Audit::log($request, 'admin.roll_deleted', 'roll', $id, []);

        return redirect()->route('admin.roll')->with('flash', ['type' => 'success', 'message' => 'Roll berhasil dihapus.']);
    }
}