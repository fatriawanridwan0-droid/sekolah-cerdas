<?php

use Illuminate\Support\Facades\Route;

require __DIR__.'/library.php';

Route::get('/', function () {
    $role = auth()->user()->role;
    return redirect($role === 'admin' ? '/admin' : ($role === 'teacher' ? '/teacher' : '/student'));
})->middleware('auth');

