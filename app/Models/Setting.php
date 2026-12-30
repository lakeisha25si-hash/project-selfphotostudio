<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    public const KEY_BRAND_NAME = 'brand_name';

    public const KEY_BRAND_TAGLINE = 'brand_tagline';

    public const KEY_STUDIO_ADDRESS = 'studio_address';

    public const KEY_WHATSAPP_NUMBER = 'whatsapp_number';

    public const KEY_ARRIVAL_POLICY = 'arrival_policy';

    public const KEY_BANK_NAME = 'bank_name';

    public const KEY_BANK_ACCOUNT_NAME = 'bank_account_name';

    public const KEY_BANK_ACCOUNT_NUMBER = 'bank_account_number';

    public const CACHE_KEY = 'kokoroom.settings';

    /**
     * Ambil seluruh pasangan key => value pengaturan dengan cache permanen yang aman saat tabel belum ada.
     *
     * @return array<string, string|null>
     */
    public static function allCached(): array
    {
        try {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return Cache::rememberForever(
                self::CACHE_KEY,
                fn (): array => self::query()->pluck('value', 'key')->all(),
            );
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Ambil satu nilai pengaturan; kembalikan $default bila tidak tersedia atau string kosong.
     */
    public static function getValue(string $key, ?string $default = null): ?string
    {
        $value = self::allCached()[$key] ?? null;

        if ($value === null || $value === '') {
            return $default;
        }

        return (string) $value;
    }

    /**
     * Simpan beberapa pengaturan sekaligus lalu bersihkan cache.
     *
     * @param  array<string, string|null>  $pairs
     */
    public static function setMany(array $pairs): void
    {
        foreach ($pairs as $key => $value) {
            self::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }

        self::clearCache();
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public static function brandName(): string
    {
        return (string) self::getValue(
            self::KEY_BRAND_NAME,
            config('studio.brand.name', config('app.name', 'KOKOROOM')),
        );
    }

    public static function brandTagline(): string
    {
        return (string) self::getValue(
            self::KEY_BRAND_TAGLINE,
            config('studio.brand.tagline', 'Atur pose sendiri. Foto sendiri. Di studio atau langsung di rumahmu.'),
        );
    }

    public static function studioAddress(): string
    {
        return (string) self::getValue(
            self::KEY_STUDIO_ADDRESS,
            config('studio.brand.studio_address', ''),
        );
    }

    public static function whatsappNumber(): string
    {
        return (string) self::getValue(
            self::KEY_WHATSAPP_NUMBER,
            config('studio.brand.whatsapp_number', ''),
        );
    }

    public static function arrivalPolicy(): string
    {
        return (string) self::getValue(
            self::KEY_ARRIVAL_POLICY,
            config('studio.brand.arrival_policy', 'Harap hadir minimal 15 menit sebelum jadwal sesi dimulai.'),
        );
    }

    /**
     * @return array{bank_name: string, bank_account_name: string, bank_account_number: string}
     */
    public static function bankInfo(): array
    {
        return [
            'bank_name' => (string) self::getValue(
                self::KEY_BANK_NAME,
                config('studio.brand.bank_name', ''),
            ),
            'bank_account_name' => (string) self::getValue(
                self::KEY_BANK_ACCOUNT_NAME,
                config('studio.brand.bank_account_name', ''),
            ),
            'bank_account_number' => (string) self::getValue(
                self::KEY_BANK_ACCOUNT_NUMBER,
                config('studio.brand.bank_account_number', ''),
            ),
        ];
    }
}
