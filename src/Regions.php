<?php

declare(strict_types=1);

namespace Digitalku\Modules\Shipping;

use Digitalku\Modules\Shipping\Data\Address;
use Digitalku\Modules\Shipping\Models\Region;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Indonesian regions: lists for address forms and matching typed names to region codes. */
class Regions
{
    public const DATA = __DIR__.'/../database/data/wilayah.csv.gz';

    /** Load the bundled dataset (replaces existing rows). */
    public static function import(): int
    {
        $rows = [];
        $fh = gzopen(self::DATA, 'r');
        if ($fh === false) {
            return 0;
        }
        gzgets($fh); // header
        while (($line = gzgets($fh)) !== false) {
            $r = str_getcsv(rtrim($line, "\r\n"), ',', '"', '');
            if (count($r) < 2 || $r[0] === null || $r[1] === null) {
                continue;
            }
            $kode = (string) $r[0];
            $parts = explode('.', $kode);
            $rows[] = ['kode' => $kode, 'nama' => trim((string) $r[1]), 'tingkat' => count($parts), 'induk' => count($parts) > 1 ? implode('.', array_slice($parts, 0, -1)) : null];
        }
        gzclose($fh);

        DB::table('dk_shipping_regions')->delete();
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('dk_shipping_regions')->insert($chunk);
        }

        return count($rows);
    }

    /** @return array<string, string> kode => nama */
    public function children(?string $induk): array
    {
        return Region::query()->when($induk === null, fn ($q) => $q->where('tingkat', 1), fn ($q) => $q->where('induk', $induk))
            ->orderBy('nama')->pluck('nama', 'kode')->all();
    }

    public function name(?string $kode): ?string
    {
        return $kode === null ? null : Region::query()->whereKey($kode)->value('nama');
    }

    /**
     * Region codes for an address typed by a person ("Kota Bandung", "bandung", "Jabar"…
     * only exact-ish names match; nothing is guessed across provinces).
     *
     * @return array{provinsi: string|null, kota: string|null, kecamatan: string|null}
     */
    public function match(Address $a): array
    {
        $kode = $a->kodeWilayah;
        if ($kode !== null && Region::query()->whereKey($kode)->exists()) {
            $p = explode('.', $kode);

            return ['provinsi' => $p[0], 'kota' => isset($p[1]) ? $p[0].'.'.$p[1] : null, 'kecamatan' => isset($p[2]) ? $kode : null];
        }

        $prov = $this->find(1, null, $a->provinsi);
        $kota = $prov !== null ? $this->find(2, $prov, $a->kota) : null;
        $kec = $kota !== null ? $this->find(3, $kota, $a->kecamatan) : null;

        return ['provinsi' => $prov, 'kota' => $kota, 'kecamatan' => $kec];
    }

    private function find(int $tingkat, ?string $induk, ?string $nama): ?string
    {
        if ($nama === null || trim($nama) === '') {
            return null;
        }
        $want = self::norm($nama);
        $candidates = Region::query()->where('tingkat', $tingkat)->when($induk !== null, fn ($q) => $q->where('induk', $induk))->get(['kode', 'nama']);
        foreach ($candidates as $r) {
            if (self::norm($r->nama) === $want || $r->kode === trim($nama)) {
                return $r->kode;
            }
        }
        // "Bandung" without "Kota"/"Kab": only when exactly one region has that name.
        $bare = fn (string $n) => trim((string) preg_replace('/^(kab|kota|provinsi) /', '', self::norm($n)));
        $hits = $candidates->filter(fn (Region $r) => $bare($r->nama) === $bare($nama));

        return $hits->count() === 1 ? $hits->first()?->kode : null;
    }

    /** "Kabupaten Bandung" / "Kab. Bandung" → "kab bandung"; "Kota Bandung" → "kota bandung"; "DKI Jakarta" → "dki jakarta". */
    public static function norm(string $s): string
    {
        $s = Str::lower(Str::ascii($s));
        $s = str_replace(['daerah khusus ibukota', 'daerah istimewa', 'kota administrasi', 'kabupaten administrasi'], ['dki', 'di', 'kota', 'kab'], $s);
        $s = (string) preg_replace('/\bkabupaten\b|\bkab\b\.?/', 'kab', $s);
        $s = (string) preg_replace('/[^a-z0-9]+/', ' ', $s);

        return trim($s);
    }
}
