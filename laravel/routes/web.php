<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $role = auth()->user()->role;
    return redirect($role === 'admin' ? '/admin' : ($role === 'teacher' ? '/teacher' : '/student'));
})->middleware('auth');

