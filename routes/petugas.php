<?php

use App\Http\Controllers\Petugas\LoanController;
use App\Http\Controllers\Petugas\MemberController;
use Illuminate\Support\Facades\Route;

// Petugas manage members and loans; admins keep full access through the petugas gate.
Route::middleware(['auth', 'verified', 'can:petugas'])->group(function () {
    Route::resource('members', MemberController::class)->except(['show']);

    Route::resource('loans', LoanController::class)->only(['index', 'create', 'store']);
    Route::patch('loans/{loan}/return', [LoanController::class, 'returnLoan'])->name('loans.return');
});
