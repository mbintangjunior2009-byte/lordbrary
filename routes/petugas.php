<?php

use App\Http\Controllers\Petugas\MemberController;
use Illuminate\Support\Facades\Route;

// Petugas manage members; admins keep full access through the petugas gate.
Route::middleware(['auth', 'verified', 'can:petugas'])->group(function () {
    Route::resource('members', MemberController::class)->except(['show']);
});
