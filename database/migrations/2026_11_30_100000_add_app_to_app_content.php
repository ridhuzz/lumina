<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Satu backend untuk beberapa aplikasi mobile: modul menu, modul depan, dan
 * banner kini milik satu aplikasi (kolom `app`). Baris lama menjadi milik
 * Lumina; isi awal aplikasi JAMO (jaminan sosial pekerja) ditambahkan di sini.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['modules', 'front_modules', 'banners'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('app', 20)->default('lumina')->after('id')->index();
            });
        }

        // ID modul unik per aplikasi, bukan lagi untuk seluruh tabel.
        Schema::table('modules', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->unique(['app', 'code']);
        });
        Schema::table('front_modules', function (Blueprint $table) {
            $table->dropUnique(['section', 'code']);
            $table->unique(['app', 'section', 'code']);
        });

        $now = now();

        $modules = [
            // [code, name, name_en, icon, badge, badge_en, aktif]
            // Delapan pertama mengikuti urutan "Layanan Lainnya" di beranda.
            ['iuran', 'Pembayaran Iuran', 'Pay Contribution', 'payment', null, null, false],
            ['promo', 'Promo', 'Promo', 'promo', null, null, false],
            ['pengkinian', 'Pengkinian Data', 'Update Data', 'profile', null, null, false],
            ['mitra', 'Mitra', 'Partners', 'partner', null, null, false],
            ['info', 'Info Program', 'Program Info', 'info', null, null, false],
            ['laporan', 'Pelaporan', 'Reports', 'statement', null, null, true],
            ['kantor', 'Kantor Cabang', 'Branch Office', 'office', null, null, false],
            ['pengaduan', 'Pengaduan', 'Complaints', 'support', null, null, false],
            ['klaim', 'Klaim JHT', 'JHT Claim', 'claim', null, null, true],
            ['riwayat', 'Riwayat Saldo', 'Balance History', 'history', null, null, true],
            ['kartu', 'Kartu Digital', 'Digital Card', 'card', null, null, true],
            ['lainnya', 'Lainnya', 'More', 'more', null, null, false],
        ];
        DB::table('modules')->insert(array_map(fn (array $r, int $i): array => [
            'app' => 'jamo',
            'code' => $r[0],
            'name' => $r[1],
            'name_en' => $r[2],
            'icon' => $r[3],
            'badge' => $r[4],
            'badge_en' => $r[5],
            'is_active' => $r[6],
            'sort_order' => $i + 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], $modules, array_keys($modules)));

        $front = [
            // [bagian, code, name, name_en, icon]
            ['quick', 'kartu', 'Kartu Digital', 'Digital Card', 'card'],
            ['quick', 'lacak', 'Lacak Klaim', 'Track Claim', 'track'],
            ['quick', 'kantor', 'Kantor Cabang', 'Branch Office', 'office'],
            ['quick', 'pengaduan', 'Pengaduan', 'Complaints', 'support'],
            ['service', 'daftar', 'Pendaftaran Peserta', 'Member Registration', 'register'],
            ['service', 'promo', 'Promo {app}', '{app} Promo', 'promo'],
            ['service', 'perumahan', 'Manfaat Perumahan', 'Housing Benefit', 'housing'],
            ['service', 'beasiswa', 'Beasiswa Anak', 'Child Scholarship', 'scholarship'],
            ['service', 'info', 'Info Program', 'Program Info', 'info'],
        ];
        DB::table('front_modules')->insert(array_map(fn (array $r, int $i): array => [
            'app' => 'jamo',
            'section' => $r[0],
            'code' => $r[1],
            'name' => $r[2],
            'name_en' => $r[3],
            'icon' => $r[4],
            'is_active' => true,
            'sort_order' => $i + 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], $front, array_keys($front)));
    }

    public function down(): void
    {
        foreach (['modules', 'front_modules', 'banners'] as $name) {
            DB::table($name)->where('app', '!=', 'lumina')->delete();
        }

        Schema::table('modules', function (Blueprint $table) {
            $table->dropUnique(['app', 'code']);
            $table->unique('code');
        });
        Schema::table('front_modules', function (Blueprint $table) {
            $table->dropUnique(['app', 'section', 'code']);
            $table->unique(['section', 'code']);
        });

        foreach (['modules', 'front_modules', 'banners'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropIndex(['app']);
                $table->dropColumn('app');
            });
        }
    }
};
