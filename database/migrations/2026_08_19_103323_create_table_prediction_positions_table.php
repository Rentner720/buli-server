<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('table_prediction_positions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('table_prediction_id')
                ->constrained('table_predictions')
                ->cascadeOnDelete();

            $table->foreignId('team_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedTinyInteger('position');

            $table->timestamps();

            $table->unique(['table_prediction_id', 'team_id']);
            $table->unique(['table_prediction_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('table_prediction_positions');
    }
};
