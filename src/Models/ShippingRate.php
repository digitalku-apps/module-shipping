<?php

declare(strict_types=1);

namespace Digitalku\Modules\Shipping\Models;

use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Manual shipping rate for a zone.
 *
 * @property int $id
 * @property string $nama
 * @property string $kode
 * @property string|null $provinsi
 * @property string|null $kota
 * @property int $biaya_tetap
 * @property int $biaya_per_kg
 * @property int|null $gratis_di_atas
 * @property string|null $estimasi
 * @property bool $aktif
 * @property int $urutan
 * @property-read Region|null $provinsiRegion
 * @property-read Region|null $kotaRegion
 */
class ShippingRate extends Model
{
    use Auditable;

    protected $table = 'dk_shipping_rates';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'biaya_tetap' => 'integer', 'biaya_per_kg' => 'integer', 'gratis_di_atas' => 'integer'];
    }

    /** @return BelongsTo<Region, $this> */
    public function provinsiRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'provinsi');
    }

    /** @return BelongsTo<Region, $this> */
    public function kotaRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'kota');
    }

    /** 2 = city, 1 = province, 0 = everywhere. */
    public function specificity(): int
    {
        return $this->kota !== null ? 2 : ($this->provinsi !== null ? 1 : 0);
    }

    public function biayaUntuk(int $kg, int $nilai): int
    {
        if ($this->gratis_di_atas !== null && $this->gratis_di_atas > 0 && $nilai >= $this->gratis_di_atas) {
            return 0;
        }

        return $this->biaya_tetap + $this->biaya_per_kg * $kg;
    }

    public function zonaLabel(): string
    {
        return $this->kotaRegion !== null ? $this->kotaRegion->nama : ($this->provinsiRegion !== null ? $this->provinsiRegion->nama : __('shipping::shipping.rates.semua'));
    }
}
