<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('change_logs', function (Blueprint $table) {
            $table->id();
            // No foreign keys: entries must survive deleted users.
            $table->unsignedBigInteger('admin_id');
            $table->string('admin_name');
            $table->unsignedSmallInteger('season');
            $table->string('summary');
            $table->json('details');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('change_logs');
    }
};
