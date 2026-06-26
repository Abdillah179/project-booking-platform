<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $table = 'bookings';

    protected $fillable = [
        'booking_code',
        'room_id',
        'coupon_id',
        'customer_name',
        'customer_email',
        'check_in_date',
        'check_out_date',
        'total_nights',
        'price_per_night',
        'subtotal',
        'auto_discount_amount',
        'coupon_discount_amount',
        'final_price',
        'status',
    ];

    protected $casts = [
        'check_in_date'          => 'date',
        'check_out_date'         => 'date',
        'price_per_night'        => 'decimal:2',
        'subtotal'               => 'decimal:2',
        'auto_discount_amount'   => 'decimal:2',
        'coupon_discount_amount' => 'decimal:2',
        'final_price'            => 'decimal:2',
    ];

    public function room()
    {
        return $this->belongsTo(Room::class, 'room_id', 'id');
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class, 'coupon_id', 'id');
    }

    public function statusHistories()
    {
        return $this->hasMany(BookingStatusHistory::class, 'booking_id', 'id');
    }

    public function payment()
    {
        return $this->hasOne(Payment::class, 'booking_id', 'id');
    }

    public function couponUsage()
    {
        return $this->hasOne(CouponUsage::class, 'booking_id', 'id');
    }

    public function isPending(): bool
    {
        return $this->status === 'PENDING';
    }

    public function isPaid(): bool
    {
        return $this->status === 'PAID';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'CANCELLED';
    }
}
