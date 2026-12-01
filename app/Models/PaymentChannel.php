<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PaymentChannel extends Model
{
    public const CODE_CASH = 'cash';
    public const CODE_GCASH = 'gcash';
    public const CODE_BANK_TRANSFER = 'bank_transfer';

    protected $fillable = [
        'code',
        'label',
        'bank_name',
        'account_name',
        'account_number',
        'qr_image_path',
        'instructions',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(function () {
            static::flushCache();
        });

        static::deleted(function () {
            static::flushCache();
        });
    }

    /**
     * Flush the cached payment channels map.
     */
    public static function flushCache(): void
    {
        Cache::forget('cca_payment_channels_map');
    }

    /**
     * Retrieve all payment channels keyed by code (cash, gcash, bank_transfer).
     */
    public static function getChannelsMap(): array
    {
        try {
            return Cache::remember('cca_payment_channels_map', 3600, function () {
                return static::orderBy('id')->get()->keyBy('code')->all();
            });
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Get display account number with fallback.
     */
    public function getDisplayAccountNumberAttribute(): string
    {
        if (!empty($this->account_number)) {
            return $this->account_number;
        }

        return match ($this->code) {
            self::CODE_GCASH => '0917-501-2345',
            self::CODE_BANK_TRANSFER => '0012-3456-7890',
            default => '—',
        };
    }

    /**
     * Get display account name with fallback.
     */
    public function getDisplayAccountNameAttribute(): string
    {
        if (!empty($this->account_name)) {
            return $this->account_name;
        }

        return match ($this->code) {
            self::CODE_BANK_TRANSFER => 'Christ Centered Academy of Lipa City Inc.',
            default => 'Christ Centered Academy',
        };
    }

    /**
     * Get the authorized portal QR image route if a QR image is stored.
     */
    public function getQrUrlAttribute(): ?string
    {
        if (empty($this->qr_image_path)) {
            return null;
        }

        return route('payment-channels.qr', ['code' => $this->code, 'v' => $this->updated_at?->timestamp ?? 1]);
    }
}
