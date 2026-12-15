<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Laboran (Langsung aktif, tidak perlu ganti password awal)
        User::create([
            'nim_nip' => 'laboran01',
            'name' => 'Admin Laboran Informatika',
            'email' => 'laboran@umsida.ac.id',
            'no_hp' => '081234567890',
            'role' => 'laboran',
            'is_password_changed' => true,
            'password' => Hash::make('laboran123'),
        ]);

        // 2. Akun Contoh Mahasiswa (Password default = NIM, wajib ganti password saat login pertama)
        User::create([
            'nim_nip' => '241080200065',
            'name' => 'Apriza Wahyu Setiawan',
            'email' => null,
            'no_hp' => null,
            'role' => 'mahasiswa',
            'is_password_changed' => false,
            'password' => Hash::make('241080200065'),
        ]);

        // 3. Akun Contoh Aslab (Password default = NIM, wajib ganti password saat login pertama)
        User::create([
            'nim_nip' => '231080200018',
            'name' => 'Aira Diandra Zanazubir M.',
            'email' => null,
            'no_hp' => '081234567890',
            'role' => 'aslab',
            'is_password_changed' => false,
            'password' => Hash::make('231080200018'),
        ]);
    }
}