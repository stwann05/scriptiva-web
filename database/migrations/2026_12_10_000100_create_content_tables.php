<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel konten website Scriptiva: layanan, paket harga, artikel,
 * testimoni, portofolio, FAQ, dan formulir konsultasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->string('excerpt', 300);
            $table->longText('body')->nullable();
            $table->json('features')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedBigInteger('price_from')->nullable();
            $table->unsignedBigInteger('price_to')->nullable();
            $table->string('price_unit')->nullable(); // mis. "per bab", "per analisis"
            $table->string('duration')->nullable();
            $table->json('features')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category')->index(); // metodologi, uji-statistik, tips-menulis, perangkat-lunak
            $table->string('excerpt', 300);
            $table->longText('body');
            $table->string('cover_image')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->unsignedSmallInteger('reading_minutes')->default(5);
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // boleh inisial, sesuai izin klien
            $table->string('role')->nullable(); // mis. "Mahasiswa S2 Manajemen"
            $table->string('institution')->nullable();
            $table->text('quote');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->boolean('has_consent')->default(false); // hanya tampil bila klien mengizinkan
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('portfolio_items', function (Blueprint $table) {
            $table->id();
            $table->string('field'); // bidang ilmu
            $table->string('level')->nullable(); // S1/S2/S3/Jurnal
            $table->string('analysis')->nullable(); // jenis analisis
            $table->string('summary', 300)->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('category')->default('umum'); // biaya, durasi, kerahasiaan, revisi, pembayaran
            $table->string('question');
            $table->text('answer');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('consultations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('whatsapp', 30);
            $table->string('institution')->nullable();
            $table->string('level', 10); // s1, s2, s3, lainnya
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('topic')->nullable();
            $table->text('message');
            $table->string('deadline')->nullable();
            $table->string('status')->default('baru')->index(); // baru, dihubungi, sepakat, selesai, batal
            $table->string('source')->nullable(); // halaman asal formulir
            $table->ipAddress('ip_address')->nullable();
            $table->timestamp('consented_at')->nullable(); // persetujuan kebijakan privasi
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultations');
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('portfolio_items');
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('articles');
        Schema::dropIfExists('packages');
        Schema::dropIfExists('services');
    }
};
