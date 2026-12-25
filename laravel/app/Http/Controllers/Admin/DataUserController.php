<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * [LEGACY/DUPLIKAT] Modul kanonik pengguna adalah /admin/users (UserController).
 * Route dan file dipertahankan untuk kompatibilitas tanpa menghapus data/tabel,
 * namun operasi tulis tidak valid/tanpa policy ditutup dan diarahkan ke modul kanonik.
 */
class DataUserController extends Controller
{
    private function redirectToCanonical()
    {
        return redirect('/admin/users')->with('flash', [
            'type' => 'warning',
            'message' => 'Modul /admin/data-user sudah digantikan oleh modul kanonik Manajemen Pengguna.',
        ]);
    }

    public function index()
    {
        return $this->redirectToCanonical();
    }

    public function create()
    {
        return $this->redirectToCanonical();
    }

    public function store(Request $request)
    {
        return $this->redirectToCanonical();
    }

    public function edit($id)
    {
        return $this->redirectToCanonical();
    }

    public function update(Request $request, $id)
    {
        return $this->redirectToCanonical();
    }

    public function destroy($id)
    {
        return $this->redirectToCanonical();
    }
}