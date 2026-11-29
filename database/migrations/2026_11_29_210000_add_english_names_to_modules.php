<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nama (dan label kecil) versi English untuk Modul Menu dan Modul Depan.
 * Opsional: bila kosong, aplikasi berbahasa English memakai nama Indonesia.
 * Modul bawaan langsung diisi terjemahannya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modules', function (Blueprint $table) {
            $table->string('name_en', 40)->nullable()->after('name');
            $table->string('badge_en', 12)->nullable()->after('badge');
        });
        Schema::table('front_modules', function (Blueprint $table) {
            $table->string('name_en', 40)->nullable()->after('name');
        });

        // Hanya untuk modul yang namanya masih bawaan (belum diubah admin).
        $modules = [
            'payment' => ['Bayar & Top Up', 'Pay & Top Up'],
            'invest' => ['Investasi', 'Investments'],
            'lifestyle' => ['Gaya Hidup', 'Lifestyle'],
            'cardless' => ['Tarik Tunai', 'Cash Withdrawal'],
            'products' => ['Produk Bank', 'Bank Products'],
            'protection' => ['Proteksi', 'Protection'],
            'history' => ['Mutasi', 'Activity'],
            'more' => ['Lainnya', 'More'],
        ];
        foreach ($modules as $code => [$name, $en]) {
            DB::table('modules')->where('code', $code)->where('name', $name)->update(['name_en' => $en]);
        }
        DB::table('modules')->where('badge', 'BARU')->update(['badge_en' => 'NEW']);

        $front = [
            'kpr' => ['Pengajuan KPR {app}', '{app} Home Loan'],
            'insurance' => ['Asuransi {app}', '{app} Insurance'],
            'invest' => ['Investasi Online', 'Online Investment'],
        ];
        foreach ($front as $code => [$name, $en]) {
            DB::table('front_modules')->where('code', $code)->where('name', $name)->update(['name_en' => $en]);
        }
    }

    public function down(): void
    {
        Schema::table('modules', function (Blueprint $table) {
            $table->dropColumn(['name_en', 'badge_en']);
        });
        Schema::table('front_modules', function (Blueprint $table) {
            $table->dropColumn('name_en');
        });
    }
};
