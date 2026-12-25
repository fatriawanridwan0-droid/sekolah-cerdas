<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * [LEGACY/DUPLIKAT] Modul kanonik kelas adalah /admin/classes (SchoolClassController).
 * Route dan file dipertahankan untuk kompatibilitas tanpa menghapus data/tabel,
 * namun operasi tulis berbahaya ke tabel `users` ditutup dan diarahkan ke modul kanonik.
 */
class DataKelasController extends Controller
{
    private function redirectToCanonical()
    {
        return redirect('/admin/classes')->with('flash', [
            'type' => 'warning',
            'message' => 'Modul /admin/data-kelas sudah digantikan oleh modul kanonik Manajemen Kelas.',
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