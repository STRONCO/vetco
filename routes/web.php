<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    return Auth::user()->isOwner()
        ? redirect()->route('portal.dashboard')
        : redirect()->route('app.dashboard');
})->name('home');
