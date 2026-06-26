<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Payment;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public function createBooking(array $data): Booking
    {
        return DB::transaction(function () use ($data) {

            $room = Room::lockForUpdate()->find($data['room_id']);

            if (!$room) {
                throw new \Exception('Room tidak ditemukan.');
            }

            if ($room->available_unit <= 0) {
                throw new \Exception('Room tidak tersedia saat ini.');
            }

            $checkIn  = Carbon::parse($data['check_in_date']);
            $checkOut = Carbon::parse($data['check_out_date']);

            if ($checkIn->lt(Carbon::today())) {
                throw new \Exception('Tanggal check-in tidak boleh sebelum hari ini.');
            }

            $totalNights = $checkIn->diffInDays($checkOut);

            if ($totalNights <= 0) {
                throw new \Exception('Total malam harus lebih dari 0.');
            }

            $overlappingBookings = Booking::where('room_id', $room->id)
                ->whereIn('status', ['PENDING', 'PAID'])
                ->where('check_in_date', '<', $data['check_out_date'])
                ->where('check_out_date', '>', $data['check_in_date'])
                ->count();

            if ($overlappingBookings >= $room->total_unit) {
                throw new \Exception('Room tidak tersedia pada tanggal yang dipilih.');
            }

            $subtotal = $totalNights * $room->price_per_night;

            $autoDiscountAmount = 0;
            if ($totalNights >= 3) {
                $autoDiscountAmount = $subtotal * 0.10;
            }

            $priceAfterAutoDiscount = $subtotal - $autoDiscountAmount;

            $couponDiscountAmount = 0;
            $couponId             = null;

            if (!empty($data['coupon_code'])) {

                $coupon = Coupon::where('code', $data['coupon_code'])
                    ->where('is_active', true)
                    ->first();

                if (!$coupon) {
                    throw new \Exception('Kode kupon tidak valid atau tidak aktif.');
                }

                if ($priceAfterAutoDiscount < $coupon->min_transaction) {
                    throw new \Exception(
                        'Total transaksi tidak memenuhi syarat minimum kupon ini. ' .
                            'Minimum transaksi: Rp ' . number_format($coupon->min_transaction, 0, ',', '.')
                    );
                }

                $alreadyUsed = CouponUsage::where('coupon_id', $coupon->id)
                    ->where('customer_email', $data['customer_email'])
                    ->exists();

                if ($alreadyUsed) {
                    throw new \Exception('Kupon ini sudah pernah digunakan oleh email Anda.');
                }

                if ($coupon->type === 'percentage') {
                    $couponDiscountAmount = $priceAfterAutoDiscount * ($coupon->value / 100);

                    if ($coupon->max_discount && $couponDiscountAmount > $coupon->max_discount) {
                        $couponDiscountAmount = $coupon->max_discount;
                    }
                } else {
                    $couponDiscountAmount = $coupon->value;
                }

                $couponId = $coupon->id;
            }

            $finalPrice = $priceAfterAutoDiscount - $couponDiscountAmount;

            if ($finalPrice < 0) {
                $finalPrice = 0;
            }

            $bookingCode = 'BK-' . strtoupper(Str::random(8)) . '-' . now()->format('YmdHis');

            $booking = Booking::create([
                'booking_code'           => $bookingCode,
                'room_id'                => $room->id,
                'coupon_id'              => $couponId,
                'customer_name'          => $data['customer_name'],
                'customer_email'         => $data['customer_email'],
                'check_in_date'          => $data['check_in_date'],
                'check_out_date'         => $data['check_out_date'],
                'total_nights'           => $totalNights,
                'price_per_night'        => $room->price_per_night,
                'subtotal'               => $subtotal,
                'auto_discount_amount'   => $autoDiscountAmount,
                'coupon_discount_amount' => $couponDiscountAmount,
                'final_price'            => $finalPrice,
                'status'                 => 'PENDING',
            ]);

            $room->decrement('available_unit');

            BookingStatusHistory::create([
                'booking_id' => $booking->id,
                'status'     => 'PENDING',
                'note'       => 'Booking berhasil dibuat.',
            ]);

            if ($couponId) {
                CouponUsage::create([
                    'coupon_id'      => $couponId,
                    'booking_id'     => $booking->id,
                    'customer_email' => $data['customer_email'],
                ]);
            }

            return $booking->load(['room.property', 'coupon']);
        });
    }

    public function payBooking(int $id, string $method = 'BANK_TRANSFER'): Booking
    {
        return DB::transaction(function () use ($id, $method) {

            $booking = Booking::findOrFail($id);

            if (!$booking->isPending()) {
                throw new \Exception(
                    'Booking tidak dapat dibayar. Status saat ini: ' . $booking->status
                );
            }

            $booking->update(['status' => 'PAID']);

            Payment::create([
                'booking_id' => $booking->id,
                'amount'     => $booking->final_price,
                'method'     => $method,
                'status'     => 'SUCCESS',
                'paid_at'    => now(),
            ]);

            BookingStatusHistory::create([
                'booking_id' => $booking->id,
                'status'     => 'PAID',
                'note'       => 'Pembayaran berhasil dikonfirmasi.',
            ]);

            return $booking->load(['room.property', 'coupon', 'payment']);
        });
    }

    public function cancelBooking(int $id): Booking
    {
        return DB::transaction(function () use ($id) {

            $booking = Booking::findOrFail($id);

            if (!$booking->isPending()) {
                throw new \Exception(
                    'Booking tidak dapat dibatalkan. Status saat ini: ' . $booking->status
                );
            }

            $booking->update(['status' => 'CANCELLED']);

            Room::where('id', $booking->room_id)->increment('available_unit');

            BookingStatusHistory::create([
                'booking_id' => $booking->id,
                'status'     => 'CANCELLED',
                'note'       => 'Booking dibatalkan oleh customer.',
            ]);

            return $booking->load(['room.property', 'coupon']);
        });
    }

    public function getById(int $id): Booking
    {
        $booking = Booking::with(['room.property', 'coupon', 'payment', 'statusHistories'])
            ->where('id', $id)->first();

        if (!$booking) {
            throw new \Exception('Booking tidak ditemukan.');
        }

        return $booking;
    }

    public function getAllBooking(): Collection
    {
        return Booking::with(['room.property', 'coupon', 'payment', 'statusHistories'])->get();
    }

    public function getAllPaidBooking(): Collection
    {
        return Booking::with(['room.property', 'coupon', 'payment', 'statusHistories'])->where('status', 'PAID')->get();
    }

    public function getAllPendingBooking(): Collection
    {
        return Booking::with(['room.property', 'coupon', 'payment', 'statusHistories'])->where('status', 'PENDING')->get();
    }

    public function getAllCancelledBooking(): Collection
    {
        return Booking::with(['room.property', 'coupon', 'payment', 'statusHistories'])->where('status', 'CANCELLED')->get();
    }

    public function getAllExpiredBooking(): Collection
    {
        return Booking::with(['room.property', 'coupon', 'payment', 'statusHistories'])->where('status', 'EXPIRED')->get();
    }
}
