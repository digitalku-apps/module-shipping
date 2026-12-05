<?php

declare(strict_types=1);

namespace Digitalku\Modules\Shipping\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $kode
 * @property string $nama
 * @property int $tingkat
 * @property string|null $induk
 */
class Region extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $primaryKey = 'kode';

    protected $table = 'dk_shipping_regions';

    protected $guarded = [];
}
