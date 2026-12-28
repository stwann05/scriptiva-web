<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('webinar_order_events', function (Blueprint $table) {
            $table->string('rejection_mail_status', 20)->nullable();
            $table->timestamp('rejection_mail_attempted_at')->nullable();
            $table->timestamp('rejection_mail_sent_at')->nullable();
            $table->string('rejection_mail_from', 255)->nullable();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Rollback manual diperlukan agar riwayat pengiriman email penolakan tidak hilang.');
    }
};
