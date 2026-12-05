<?php

use Digitalku\Modules\Shipping\Regions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Indonesian administrative regions down to districts (Kepmendagri 2025, MIT dataset by cahyadsn; see database/data).
        Schema::create('dk_shipping_regions', function (Blueprint $table) {
            $table->string('kode', 13)->primary(); // 11 | 11.01 | 11.01.01
            $table->string('nama', 100)->index();
            $table->unsignedTinyInteger('tingkat'); // 1 provinsi, 2 kabupaten/kota, 3 kecamatan
            $table->string('induk', 13)->nullable()->index();
        });

        // Manual rates: per zone (all / province / city), per kg, free above an amount.
        Schema::create('dk_shipping_rates', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100); // service shown to buyers, e.g. "Reguler"
            $table->string('kode', 50); // same code = same service; the most specific zone wins
            $table->string('provinsi', 13)->nullable(); // region code, null = all
            $table->string('kota', 13)->nullable();
            $table->unsignedInteger('biaya_tetap')->default(0);
            $table->unsignedInteger('biaya_per_kg')->default(0);
            $table->unsignedBigInteger('gratis_di_atas')->nullable();
            $table->string('estimasi', 50)->nullable();
            $table->boolean('aktif')->default(true);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
            $table->index(['kode', 'aktif']);
        });

        Regions::import();

        // A starting rate the store can edit: everywhere, per kilogram.
        DB::table('dk_shipping_rates')->insert([
            'nama' => 'Reguler', 'kode' => 'reguler', 'biaya_tetap' => 0, 'biaya_per_kg' => 15000, 'estimasi' => '2-5 hari',
            'aktif' => true, 'urutan' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('dk_shipping_rates');
        Schema::dropIfExists('dk_shipping_regions');
    }
};
