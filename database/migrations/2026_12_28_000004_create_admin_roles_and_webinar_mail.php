<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_roles', function (Blueprint $table) {
            $table->string('key', 32)->primary();
            $table->string('name', 60)->unique();
            $table->json('permissions');
            $table->timestamps();
        });
        // Frozen initial grants. Future role changes belong in a new migration or the panel.
        $defaults = [
            'supervisor' => [
                0 => 'Supervisor',
                1 => [
                    0 => 'clients.view',
                    1 => 'clients.intake',
                    2 => 'clients.identity',
                    3 => 'clients.followup',
                    4 => 'clients.sales',
                    5 => 'clients.delivery',
                    6 => 'clients.legacy',
                    7 => 'clients.download',
                    8 => 'clients.attach',
                    9 => 'clients.remove_attachment',
                    10 => 'clients.archive',
                    11 => 'clients.restore',
                    12 => 'clients.export',
                    13 => 'clients.email',
                    14 => 'webinar.classes',
                    15 => 'webinar.participants',
                    16 => 'webinar.proof',
                    17 => 'webinar.review',
                    18 => 'webinar.export',
                    19 => 'webinar.invoice',
                    20 => 'website.articles',
                    21 => 'website.services',
                    22 => 'website.testimonials',
                    23 => 'website.faqs',
                    24 => 'website.portfolio',
                    25 => 'website.visitors',
                    26 => 'admin.users_view',
                    27 => 'admin.activities',
                ],
            ],
            'operasional' => [
                0 => 'Operasional',
                1 => [
                    0 => 'clients.view',
                    1 => 'clients.intake',
                    2 => 'clients.identity',
                    3 => 'clients.followup',
                    4 => 'clients.delivery',
                    5 => 'clients.download',
                    6 => 'clients.attach',
                    7 => 'clients.remove_attachment',
                    8 => 'clients.archive',
                    9 => 'clients.restore',
                    10 => 'clients.export',
                    11 => 'clients.email',
                    12 => 'website.articles',
                    13 => 'website.services',
                    14 => 'website.testimonials',
                    15 => 'website.faqs',
                    16 => 'website.portfolio',
                    17 => 'admin.users_view',
                    18 => 'admin.activities',
                ],
            ],
            'telemarketing' => [
                0 => 'Telemarketing',
                1 => [
                    0 => 'clients.view',
                    1 => 'clients.intake',
                    2 => 'clients.identity',
                    3 => 'clients.followup',
                    4 => 'clients.sales',
                    5 => 'clients.download',
                    6 => 'clients.attach',
                    7 => 'clients.email',
                ],
            ],
            'admin_webinar' => [
                0 => 'Admin Webinar',
                1 => [
                    0 => 'webinar.classes',
                    1 => 'webinar.participants',
                    2 => 'webinar.proof',
                    3 => 'webinar.review',
                    4 => 'webinar.export',
                    5 => 'webinar.invoice',
                ],
            ],
        ];
        foreach ($defaults as $key => [$name,$permissions]) {
            DB::table('admin_roles')->insert(['key' => $key, 'name' => $name, 'permissions' => json_encode($permissions), 'created_at' => now(), 'updated_at' => now()]);
        }
        Schema::create('webinar_mail_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->foreignId('sender_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        DB::table('webinar_mail_settings')->insert(['id' => 1, 'created_at' => now(), 'updated_at' => now()]);
        Schema::table('webinar_orders', function (Blueprint $table) {
            $table->string('invoice_mail_status', 20)->default('not_sent');
            $table->timestamp('invoice_mail_attempted_at')->nullable();
            $table->timestamp('invoice_mail_sent_at')->nullable();
            $table->string('invoice_mail_from', 255)->nullable();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Rollback manual diperlukan agar role kustom, izin, dan riwayat email tidak hilang.');
    }
};
