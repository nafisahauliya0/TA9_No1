<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Modules\Buku\Models\Buku;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        User::factory()->create([
            'name' => 'User Biasa',
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        Buku::create([
            'judul' => 'Struktur Data dan Pemrograman Berorientasi Objek',
            'penulis' => 'Rinaldi Munir',
            'penerbit' => 'Informatika Bandung',
            'tahun_terbit' => 2022,
            'stok' => 12,
        ]);

        Buku::create([
            'judul' => 'Basis Data Relasional & Non-Relasional',
            'penulis' => 'Fathansyah',
            'penerbit' => 'Informatika Bandung',
            'tahun_terbit' => 2023,
            'stok' => 8,
        ]);

        Buku::create([
            'judul' => 'Modern Web Application with React and Laravel',
            'penulis' => 'Taylor Otwell',
            'penerbit' => 'O\'Reilly Media',
            'tahun_terbit' => 2024,
            'stok' => 15,
        ]);
    }
}
