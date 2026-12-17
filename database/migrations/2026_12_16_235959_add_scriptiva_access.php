<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 32)->default('telemarketing');
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('access_version')->default(1);
        });
        Schema::create('admin_activities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor')->nullable()->index();
            $table->string('event');
            $table->string('target')->nullable();
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_activities');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['role','is_active','access_version']));
    }
};
