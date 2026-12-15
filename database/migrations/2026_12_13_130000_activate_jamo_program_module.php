<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Modul "Info Program" JAMO kini punya halaman di aplikasi (daftar lima
 * program), jadi diaktifkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('modules')->where('app', 'jamo')->where('code', 'info')->update(['is_active' => true]);
    }

    public function down(): void
    {
        DB::table('modules')->where('app', 'jamo')->where('code', 'info')->update(['is_active' => false]);
    }
};
