<?php

use App\Http\Controllers\AdminUserApprovalController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/matches');

// General
Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('/matches', 'matches')->name('matches');

    Route::livewire('/overview', 'overview')->name('overview');

    Route::livewire('/user-table', 'user-table')->name('user-table');

    Route::livewire('/league-table', 'league-table')->name('league-table');

    Route::livewire('/table-prediction', 'table-prediction')->name('table-prediction');

    Route::livewire('/payout-table', 'payout-table')->name('payout-table');

    Route::view('/privacy', 'legal.privacy')->name('privacy');
});

// Admin user approval
Route::middleware(['auth', 'signed'])->group(function () {
    Route::get(
        '/admin/users/{user}/approve',
        [AdminUserApprovalController::class, 'show']
    )->name('admin.approve-user');

    Route::post(
        '/admin/users/{user}/approve',
        [AdminUserApprovalController::class, 'approve']
    )->name('admin.approve-user.store');
});