<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Modul Menu JAMO mengikuti beranda aplikasi yang baru ("Layanan Lainnya",
 * 11 modul). Daftar lama diganti; admin tetap bisa mengubahnya dari menu
 * "JAMO Apps > Modul Menu JAMO".
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $modules = [
            // [code, name, name_en, icon, aktif (punya halaman di aplikasi)]
            ['info', 'Info Program', 'Program Info', 'info', false],
            ['iuran', 'Bayar/ Autodebit', 'Pay/ Autodebit', 'payment', false],
            ['sertakan', 'Sertakan', 'Enroll', 'register', false],
            ['pengkinian', 'Pengkinian Data', 'Update Data', 'profile', false],
            ['riwayat', 'Cek Saldo JHT', 'Check JHT Balance', 'wallet', true],
            ['klaim', 'Ajukan Klaim JHT', 'Claim JHT', 'claim', true],
            ['video', 'Video Edukasi', 'Educational Videos', 'video', false],
            ['perumahan', 'Perumahan Pekerja', 'Worker Housing', 'housing', false],
            ['dana', 'Dana Siaga', 'Emergency Fund', 'fund', false],
            ['bantuan', 'Bantuan', 'Help', 'support', true],
            ['lainnya', 'Menu Lainya', 'More Menu', 'more', false],
        ];

        DB::table('modules')->where('app', 'jamo')->delete();
        DB::table('modules')->insert(array_map(fn (array $r, int $i): array => [
            'app' => 'jamo',
            'code' => $r[0],
            'name' => $r[1],
            'name_en' => $r[2],
            'icon' => $r[3],
            'is_active' => $r[4],
            'sort_order' => $i + 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], $modules, array_keys($modules)));
    }

    public function down(): void
    {
        // Daftar lama tidak dikembalikan: isinya data yang boleh diubah admin.
    }
};
