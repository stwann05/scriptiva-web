<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webinars', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->boolean('is_published')->default(false);
            $table->boolean('registration_open')->default(false);
            $table->timestamp('registration_closes_at')->nullable();
            $table->json('payment_methods')->nullable();
            $table->timestamps();
        });
        Schema::create('webinar_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('webinar_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('number');
            $table->string('title');
            $table->string('mentor');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unique(['webinar_id', 'number']);
            $table->timestamps();
        });
        Schema::create('webinar_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('webinar_id')->constrained()->restrictOnDelete();
            $table->string('tier', 20);
            $table->string('name');
            $table->unsignedInteger('price');
            $table->json('session_ids');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('webinar_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('webinar_id')->constrained()->restrictOnDelete();
            $table->string('code', 48)->unique();
            $table->string('name');
            $table->string('email')->index();
            $table->string('whatsapp', 30);
            $table->string('study_program');
            $table->string('education_level', 20);
            $table->string('semester', 20);
            $table->json('items');
            $table->unsignedBigInteger('total_amount');
            $table->json('payment_method');
            $table->string('status', 24)->default('awaiting_payment')->index();
            $table->string('proof_path')->nullable();
            $table->string('proof_name')->nullable();
            $table->timestamp('proof_submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamp('consented_at');
            $table->timestamps();
        });
        Schema::create('webinar_order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('webinar_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name')->nullable();
            $table->string('event', 50);
            $table->text('note')->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        if (DB::table('webinar_orders')->exists()) {
            throw new RuntimeException('Rollback ditolak: pesanan webinar masih tersimpan.');
        }
        foreach (['webinar_order_events', 'webinar_orders', 'webinar_packages', 'webinar_sessions', 'webinars'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
