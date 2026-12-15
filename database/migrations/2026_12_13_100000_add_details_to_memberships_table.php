<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rincian kepesertaan untuk halaman "Cek Saldo" aplikasi JAMO: upah,
     * iuran terakhir, usia pensiun, masa iuran JP dan JKP, serta program
     * yang diikuti. Semuanya opsional.
     */
    public function up(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->decimal('last_wage', 15, 2)->nullable()->after('company');
            $table->date('last_contribution_at')->nullable()->after('last_wage');
            $table->date('retirement_date')->nullable()->after('last_contribution_at');
            $table->unsignedSmallInteger('jp_months')->nullable()->after('retirement_date');
            $table->date('jkp_started_at')->nullable()->after('jp_months');
            $table->unsignedSmallInteger('jkp_months')->nullable()->after('jkp_started_at');
            $table->string('programs', 60)->nullable()->after('jkp_months'); // mis. "JKM,JKK,JHT,JP,JKP"
        });

        // Kepesertaan contoh yang aktif langsung punya rincian contoh.
        DB::table('memberships')
            ->where('number', \App\Models\Membership::SAMPLES[0][0])
            ->update(\App\Models\Membership::sampleDetails());
    }

    public function down(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->dropColumn([
                'last_wage', 'last_contribution_at', 'retirement_date',
                'jp_months', 'jkp_started_at', 'jkp_months', 'programs',
            ]);
        });
    }
};
