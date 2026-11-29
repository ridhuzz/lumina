<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1. Ikon unggahan per modul (opsional; kosong = ikon bawaan yang dipilih).
 * 2. Modul "e-Statement" sebagai shortcut ke halaman e-Statement yang sudah
 *    ada di aplikasi, ditaruh tepat setelah "Mutasi".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modules', function (Blueprint $table) {
            $table->string('icon_path')->nullable()->after('icon'); // disk "local" (privat), disajikan lewat API
        });

        if (DB::table('modules')->where('code', 'statement')->exists()) {
            return;
        }
        $after = (int) (DB::table('modules')->where('code', 'history')->value('sort_order')
            ?? DB::table('modules')->max('sort_order'));
        DB::table('modules')->where('sort_order', '>', $after)->increment('sort_order');
        DB::table('modules')->insert([
            'code' => 'statement',
            'name' => 'e-Statement',
            'icon' => 'statement',
            'badge' => null,
            'is_active' => true,
            'sort_order' => $after + 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('modules')->where('code', 'statement')->delete();
        Schema::table('modules', function (Blueprint $table) {
            $table->dropColumn('icon_path');
        });
    }
};
