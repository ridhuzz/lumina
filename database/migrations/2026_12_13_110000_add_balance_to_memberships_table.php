<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Saldo JHT dan tanggal terdaftar per kepesertaan (No. KPJ), diisi admin.
     * Saldo kosong = aplikasi memakai saldo rekening nasabah seperti semula.
     */
    public function up(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->decimal('jht_balance', 15, 2)->nullable()->after('is_active');
            $table->date('joined_at')->nullable()->after('jht_balance');
        });

        // Kepesertaan contoh yang aktif langsung punya saldo contoh.
        DB::table('memberships')
            ->where('number', \App\Models\Membership::SAMPLES[0][0])
            ->update(\App\Models\Membership::SAMPLE_BALANCE);
    }

    public function down(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->dropColumn(['jht_balance', 'joined_at']);
        });
    }
};
