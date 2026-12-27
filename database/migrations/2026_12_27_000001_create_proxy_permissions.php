<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proxy_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proxy_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status')->default('pending');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->unique(['proxy_id', 'user_id']);
        });

        Schema::table('change_logs', function (Blueprint $table) {
            $table->string('type')->default('admin')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proxy_permissions');
        Schema::table('change_logs', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropColumn('type');
        });
    }
};
