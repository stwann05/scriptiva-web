<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultations', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('level', 10)->nullable()->change();
            $table->text('message')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Do not silently invent missing contact details or erase imported clients.
        if (DB::table('consultations')->whereNull('email')->orWhereNull('level')->orWhereNull('message')->exists()) {
            throw new RuntimeException('Lengkapi email, jenjang, dan kebutuhan klien sebelum rollback migration ini.');
        }

        Schema::table('consultations', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
            $table->string('level', 10)->nullable(false)->change();
            $table->text('message')->nullable(false)->change();
        });
    }
};
