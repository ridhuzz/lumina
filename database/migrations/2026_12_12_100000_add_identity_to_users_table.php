<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Identitas nasabah untuk halaman Profil di aplikasi: nomor KTP/paspor dan
 * nomor HP. Keduanya opsional; nasabah contoh dari seeder langsung diisi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('id_number', 20)->nullable()->after('email');
            $table->string('phone', 20)->nullable()->after('id_number');
        });

        DB::table('users')->where('username', 'lumina')
            ->update(['id_number' => '3174051203900001', 'phone' => '081234567890']);
        DB::table('users')->where('username', 'bunga')
            ->update(['id_number' => '3273064507920002', 'phone' => '081298765432']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['id_number', 'phone']);
        });
    }
};
