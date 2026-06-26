<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $table = 'coupons';

    protected $fillable = [
        'code',
        'type',
        'value',
        'max_discount',
        'min_transaction',
        'is_active',
    ];

    protected $casts = [
        'value'           => 'decimal:2',
        'max_discount'    => 'decimal:2',
        'min_transaction' => 'decimal:2',
        'is_active'       => 'boolean',
    ];

    public function usages()
    {
        return $this->hasMany(CouponUsage::class, 'coupon_id', 'id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class, 'coupon_id', 'id');
    }
}
