<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Modul halaman depan aplikasi (sebelum login): baris akses cepat dan kartu
 * "Layanan Lain". Isi awal sama dengan yang sebelumnya tertanam di aplikasi,
 * jadi server yang sudah berjalan cukup menjalankan `php artisan migrate`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('front_modules', function (Blueprint $table) {
            $table->id();
            $table->string('section', 20);           // lihat FrontModule::SECTIONS
            $table->string('code', 40);              // ID modul, unik per bagian
            $table->string('name', 40);              // label; {app} = nama aplikasi
            $table->string('icon', 40);              // kunci ikon bawaan, lihat FrontModule::ICONS
            $table->string('icon_path')->nullable(); // ikon unggahan (disk "local")
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true); // nonaktif = tidak tampil
            $table->timestamps();
            $table->unique(['section', 'code']);
        });

        $now = now();
        $rows = [
            // [bagian, code, name, icon]
            ['quick', 'emoney', 'e-Money', 'emoney'],
            ['quick', 'nfc', 'NFC Pay', 'nfc'],
            ['quick', 'scan_qris', 'Scan QRIS', 'scan_qris'],
            ['quick', 'qris_transfer', 'QRIS Transfer', 'qris_transfer'],
            ['service', 'kpr', 'Pengajuan KPR {app}', 'home_loan'],
            ['service', 'insurance', 'Asuransi {app}', 'insurance'],
            ['service', 'life', '{app} Life', 'life'],
            ['service', 'digital', '{app} Digital', 'digital'],
            ['service', 'invest', 'Investasi Online', 'savings'],
        ];
        DB::table('front_modules')->insert(array_map(fn (array $r, int $i): array => [
            'section' => $r[0],
            'code' => $r[1],
            'name' => $r[2],
            'icon' => $r[3],
            'is_active' => true,
            'sort_order' => $i + 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], $rows, array_keys($rows)));
    }

    public function down(): void
    {
        Schema::dropIfExists('front_modules');
    }
};
