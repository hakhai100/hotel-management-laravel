<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HotelSetting extends Model
{
    protected $fillable = [
        'hotel_name',
        'phone',
        'address',
        'currency_symbol',
        'exchange_rate',
        'check_in_time',
        'check_out_time',
        'aba_qr_path',
        'aba_account_name',
        'aba_account_number',
    ];

    protected $casts = [
        'exchange_rate' => 'decimal:2',
    ];

    public static function current(): self
    {
        return static::first() ?? static::create([
            'hotel_name' => 'Grand Hotel',
            'phone' => '',
            'address' => '',
            'currency_symbol' => '$',
            'exchange_rate' => 4100,
            'check_in_time' => '14:00',
            'check_out_time' => '12:00',
            'aba_qr_path' => null,
            'aba_account_name' => null,
            'aba_account_number' => null,
        ]);
    }

    public function getAbaQrUrlAttribute(): ?string
    {
        if (!empty($this->aba_qr_path)) {
            $version = optional($this->updated_at)->timestamp ?? time();
            return asset('storage/' . ltrim($this->aba_qr_path, '/')) . '?v=' . $version;
        }

        if (file_exists(public_path('images/aba-qr.png'))) {
            return asset('images/aba-qr.png') . '?v=' . filemtime(public_path('images/aba-qr.png'));
        }

        return null;
    }

    public function formatMoney(float|int|string $usdAmount, bool $withSign = false): string
    {
        $amount = (float) $usdAmount;
        $isKhr = ($this->currency_symbol ?? '$') === '៛';
        $rate = (float) ($this->exchange_rate ?? 4100);

        $converted = $isKhr ? ($amount * $rate) : $amount;
        $decimals = $isKhr ? 0 : 2;
        $absFormatted = number_format(abs($converted), $decimals);

        if ($withSign) {
            $prefix = $converted >= 0 ? '+' : '-';
            return $prefix . ($this->currency_symbol ?? '$') . $absFormatted;
        }

        $negPrefix = $converted < 0 ? '-' : '';
        return $negPrefix . ($this->currency_symbol ?? '$') . $absFormatted;
    }
}