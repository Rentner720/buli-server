<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The earlier removal migration has an empty up(), so fresh databases still have these.
        foreach (['home_team', 'away_team', 'home_team_short', 'away_team_short'] as $column) {
            if (Schema::hasColumn('fixtures', $column)) {
                Schema::table('fixtures', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }
};
