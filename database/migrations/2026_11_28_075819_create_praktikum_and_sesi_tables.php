<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('praktikums', function (Blueprint $table) {
            $table->id();
            $table->string('nama_praktikum');
            $table->string('nama_lab');
            $table->string('tahun_ajaran')->default('Ganjil 2026/2027');
            $table->boolean('is_pindah_kelompok_open')->default(true);
            $table->timestamps();
        });

        Schema::create('sesi_praktikums', function (Blueprint $table) {
            $table->id();
            $table->foreignId('praktikum_id')->constrained('praktikums')->cascadeOnDelete();
            $table->unsignedTinyInteger('nomor_sesi');
            $table->string('judul_sesi');
            $table->string('file_modul')->nullable();
            $table->dateTime('acc_deadline')->nullable();
            $table->dateTime('revisi_deadline')->nullable();
            $table->dateTime('final_deadline')->nullable();
            $table->boolean('is_open')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_praktikums');
        Schema::dropIfExists('praktikums');
    }
};