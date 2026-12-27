<?php

use Illuminate\Support\Facades\Route;
use App\Models\Fixture;

Route::redirect('/', '/matches');

// General
Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('/matches', 'matches')->name('matches');

    Route::livewire('/overview', 'overview')->name('overview');

    Route::livewire('/user-table', 'user-table')->name('user-table');

    Route::livewire('/league-table', 'league-table')->name('league-table');

    Route::livewire('/table-prediction', 'table-prediction')
        ->middleware('can:see-table-prediction')
        ->name('table-prediction');

    Route::livewire('/payout-table', 'payout-table')
        ->middleware('can:see-payout-table')
        ->name('payout-table');

    Route::view('/privacy', 'legal.privacy')->name('privacy');
});

Route::get('/matches/print/{matchday?}', function (?int $matchday = null) {
    $matchdays = Fixture::with(['homeTeam', 'awayTeam'])
        ->where('season', Fixture::currentSeason())
        ->when($matchday, fn ($query) => $query->where('matchday', $matchday))
        ->orderBy('matchday')
        ->orderBy('kickoff_at') // ggf. Spaltennamen anpassen
        ->get()
        ->groupBy('matchday');

    abort_if($matchdays->isEmpty(), 404);

    return view('components.matches-print', ['matchdays' => $matchdays]);
})->middleware(['auth', 'verified'])->whereNumber('matchday')->name('matches.print');

// Admin
Route::middleware(['auth', 'verified', 'can:admin'])->group(function () {
    Route::livewire('/admin', 'admin')->name('admin');
});
