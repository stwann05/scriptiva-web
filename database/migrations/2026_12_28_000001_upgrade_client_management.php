<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Support\WhatsAppConsultation;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('consultations', function (Blueprint $table) {
            $table->string('whatsapp_normalized', 30)->nullable()->index();
            $table->softDeletes();
        });

        Schema::create('consultation_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name')->nullable();
            $table->string('event', 32);
            $table->string('from_status')->nullable();
            $table->string('to_status')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('created_at');
            $table->index(['consultation_id', 'created_at']);
        });

        // Serializes intake checks across manual/CSV edits and website submissions on MySQL.
        Schema::create('consultation_intake_mutex', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
        });
        DB::table('consultation_intake_mutex')->insert(['id' => 1]);

        DB::table('consultations')->orderBy('id')->chunkById(200, function ($clients) {
            foreach ($clients as $client) {
                DB::table('consultations')->where('id', $client->id)->update([
                    'whatsapp_normalized' => WhatsAppConsultation::normalizePhone($client->whatsapp),
                ]);
                // The previous status and note are known, but the actual time/author of changes is not.
                DB::table('consultation_histories')->insert([
                    'consultation_id' => $client->id, 'event' => 'legacy_snapshot',
                    'to_status' => $client->status, 'note' => $client->admin_notes,
                    'created_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        if (DB::table('consultations')->whereNotNull('deleted_at')->exists() ||
            DB::table('consultation_histories')->where('event', '!=', 'legacy_snapshot')->exists()) {
            throw new RuntimeException('Rollback ditolak: arsip atau riwayat V2 masih tersimpan. Buat backup dan rencana migrasi data terlebih dahulu.');
        }
        Schema::dropIfExists('consultation_intake_mutex');
        Schema::dropIfExists('consultation_histories');
        Schema::table('consultations', function (Blueprint $table) {
            $table->dropIndex(['whatsapp_normalized']);
            $table->dropColumn('whatsapp_normalized');
            $table->dropSoftDeletes();
        });
    }
};
