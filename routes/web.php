<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/matches');

Route::middleware('auth')->group(function () {
    Route::livewire('/matches', 'matches')->name('matches');

    Route::livewire('/overview', 'overview')->name('overview');

    Route::livewire('/user-table', 'user-table')->name('user-table');

    Route::livewire('/league-table', 'league-table')->name('league-table');

    Route::livewire('/table-prediction', 'table-prediction')->name('table-prediction');

    Route::livewire('/payout-table', 'payout-table')->name('payout-table');

    Route::view('/privacy', 'legal.privacy')->name('privacy');
});