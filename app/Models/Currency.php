<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Currency extends Model
{
    use HasFactory;

    protected $fillable = [
        'currency',
        'name',
    ];

    /**
     * Get all exchange rates for this currency.
     */
    public function exchangeRates(): HasMany
    {
        return $this->hasMany(ExchangeRate::class);
    }

    /**
     * Get the latest exchange rate for this currency.
     */
    public function latestExchangeRate(): HasOne
    {
        return $this->hasOne(ExchangeRate::class)->latestOfMany('date');
    }
}
