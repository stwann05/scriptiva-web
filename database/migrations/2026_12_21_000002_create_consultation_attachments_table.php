<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultation_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->constrained()->cascadeOnDelete();
            $table->string('original_name');
            $table->string('path')->unique();
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('consultation_attachments')->exists()) {
            throw new RuntimeException('Migration lampiran tidak dapat di-rollback selama masih ada dokumen klien.');
        }
        Schema::dropIfExists('consultation_attachments');
    }
};
