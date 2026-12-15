<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengumpulan_laporans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_praktikum_id')->constrained('sesi_praktikums')->cascadeOnDelete();
            $table->foreignId('kelompok_id')->constrained('kelompoks')->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('users')->cascadeOnDelete();
            $table->enum('tahap', ['acc', 'revisi', 'final'])->default('acc');
            $table->unsignedInteger('versi_revisi')->nullable();
            $table->string('nama_file');
            $table->string('path_file');
            $table->dateTime('uploaded_at');
            $table->dateTime('seen_by_aslab_at')->nullable();
            $table->boolean('is_upload_unlocked')->default(false);
            $table->timestamps();
        });

        Schema::create('laporan_komentars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengumpulan_laporan_id')->constrained('pengumpulan_laporans')->cascadeOnDelete();
            $table->foreignId('aslab_id')->constrained('users')->cascadeOnDelete();
            $table->string('bagian_dokumen')->nullable();
            $table->text('isi_komentar');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_komentars');
        Schema::dropIfExists('pengumpulan_laporans');
    }
};