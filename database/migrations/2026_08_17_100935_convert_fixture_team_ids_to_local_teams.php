<?php

use App\Models\Fixture;
use App\Models\Team;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $fixtures = Fixture::all();

        foreach ($fixtures as $fixture) {
            $homeTeam = Team::where('external_id', $fixture->home_team_id)->firstOrFail();
            $awayTeam = Team::where('external_id', $fixture->away_team_id)->firstOrFail();

            $fixture->update([
                'home_team_id' => $homeTeam->id,
                'away_team_id' => $awayTeam->id,
            ]);
        }

        Schema::table('fixtures', function (Blueprint $table) {
            $table->foreign('home_team_id')
                ->references('id')
                ->on('teams')
                ->cascadeOnDelete();

            $table->foreign('away_team_id')
                ->references('id')
                ->on('teams')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('fixtures', function (Blueprint $table) {
            $table->dropForeign(['home_team_id']);
            $table->dropForeign(['away_team_id']);
        });
    }
};