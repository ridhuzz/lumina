<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nasabah bank (Lumina) dan peserta jaminan tenaga kerja (JAMO) dipisah:
     * tiap user milik satu aplikasi. User lama menjadi nasabah bank.
     *
     * Nasabah bank yang sempat diberi kepesertaan JAMO dibuatkan peserta JAMO
     * tersendiri (nama, NIK, nomor HP, dan PIN sama; email berakhiran
     * @jamo.test), lalu kepesertaannya dipindahkan ke sana.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('app', 20)->default('lumina')->after('id')->index();
        });

        $owners = DB::table('users')
            ->whereIn('id', DB::table('memberships')->select('user_id'))
            ->get();

        foreach ($owners as $owner) {
            $local = strstr($owner->email, '@', true) ?: 'peserta';
            $email = $this->free('email', $local, '@jamo.test');
            $username = $this->free('username', $local.'.jamo', '');
            $now = now();

            $id = DB::table('users')->insertGetId([
                'app' => 'jamo',
                'name' => $owner->name,
                'username' => $username,
                'email' => $email,
                'id_number' => $owner->id_number,
                'phone' => $owner->phone,
                'password' => $owner->password,
                'pin' => $owner->pin,
                'is_admin' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Rekening internal: dipakai API profil dan riwayat saldo aplikasi.
            do {
                $number = '7700'.str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            } while (DB::table('accounts')->where('number', $number)->exists());
            DB::table('accounts')->insert([
                'user_id' => $id,
                'number' => $number,
                'type' => 'Jaminan Hari Tua',
                'balance' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('memberships')->where('user_id', $owner->id)->update(['user_id' => $id]);
        }
    }

    /** Nilai $column yang belum dipakai: "$base$suffix", lalu "$base2$suffix", dst. */
    private function free(string $column, string $base, string $suffix): string
    {
        $n = 1;
        do {
            $value = $base.($n > 1 ? $n : '').$suffix;
            $n++;
        } while (DB::table('users')->where($column, $value)->exists());

        return $value;
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['app']);
            $table->dropColumn('app');
        });
    }
};
