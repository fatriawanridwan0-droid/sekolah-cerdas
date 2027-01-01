<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AlpRegistrationController;

require __DIR__.'/library.php';

Route::get('/', function () {
    $user = auth()->user();
    $role = $user->role;
    $isLibraryStaff = $role === 'teacher'
        && ! \Illuminate\Support\Facades\Gate::forUser($user)->allows('teacher.access')
        && $user->roles()->whereIn('code', ['pustakawan', 'kepala_perpustakaan'])->exists();
    if ($isLibraryStaff) {
        return redirect('/library');
    }
    return redirect($role === 'admin' ? '/admin' : ($role === 'teacher' ? '/teacher' : '/student'));
})->middleware('auth');

// Routes registrasi baru
Route::get('/register', [App\Http\Controllers\Auth\RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [App\Http\Controllers\Auth\RegisterController::class, 'register'])->name('register.submit');
Route::get('/alp/registration', [AlpRegistrationController::class, 'create'])->name('alp.registration.create');
Route::post('/alp/registration', [AlpRegistrationController::class, 'store'])->name('alp.registration.store');

