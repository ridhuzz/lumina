<?php

use App\Models\Membership;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nomor kartu 16 digit disimpan di data kepesertaan. Sebelumnya dibuat di
     * aplikasi dari No. KPJ; kepesertaan lama diisi nomor yang sama dengan
     * yang selama ini tampil, lewat Membership::defaultCardNumber().
     */
    public function up(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->string('card_number', 19)->nullable()->after('number');
        });

        foreach (DB::table('memberships')->select('id', 'number')->get() as $m) {
            DB::table('memberships')->where('id', $m->id)
                ->update(['card_number' => Membership::defaultCardNumber($m->number)]);
        }
    }

    public function down(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->dropColumn('card_number');
        });
    }
};
