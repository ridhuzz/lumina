<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Halaman Cek Saldo JAMO: jumlah tenaga kerja perusahaan dan bulan iuran
     * terakhir (berbeda dari tanggal pembayarannya). Keduanya opsional.
     */
    public function up(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->unsignedInteger('employee_count')->nullable()->after('company');
            $table->date('last_contribution_period')->nullable()->after('last_wage');
        });

        // Kepesertaan contoh yang aktif langsung punya isian contoh.
        DB::table('memberships')
            ->where('number', \App\Models\Membership::SAMPLES[0][0])
            ->update(\App\Models\Membership::sampleCompany());
    }

    public function down(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->dropColumn(['employee_count', 'last_contribution_period']);
        });
    }
};
