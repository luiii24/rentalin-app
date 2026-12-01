<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalItem extends Model
{
    protected $fillable = [
        'rental_id',
        'vehicle_id',
        'price_per_day',
        'duration_days',
        'subtotal',
    ];

    protected $casts = [
        'price_per_day' => 'integer',
        'duration_days' => 'integer',
        'subtotal'      => 'integer',
    ];

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}