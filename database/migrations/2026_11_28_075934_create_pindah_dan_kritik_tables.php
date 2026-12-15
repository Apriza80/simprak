<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pindah_kelompoks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('praktikum_id')->constrained('praktikums')->cascadeOnDelete();
            $table->foreignId('kelompok_asal_id')->constrained('kelompoks')->cascadeOnDelete();
            $table->foreignId('kelompok_tujuan_id')->constrained('kelompoks')->cascadeOnDelete();
            $table->text('alasan');
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->string('catatan_laboran')->nullable();
            $table->timestamps();
        });

        Schema::create('kritik_sarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_anonim')->default(true);
            $table->enum('kategori', ['aslab', 'lab', 'sistem', 'lainnya']);
            $table->string('nama_lab')->nullable();
            $table->foreignId('praktikum_id')->nullable()->constrained('praktikums')->nullOnDelete();
            $table->string('topik_lainnya')->nullable();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('pesan');
            $table->string('foto_bukti')->nullable();
            $table->enum('status', ['diterima', 'ditinjau', 'selesai'])->default('diterima');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kritik_sarans');
        Schema::dropIfExists('pindah_kelompoks');
    }
};