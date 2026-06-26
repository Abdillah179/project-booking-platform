<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateBookingRequest;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(
        private BookingService $bookingService
    ) {}

    public function createBooking(CreateBookingRequest $request): JsonResponse
    {
        try {
            $booking = $this->bookingService->createBooking(
                $request->validated()
            );

            return response()->json([
                'success' => true,
                'message' => 'Booking berhasil dibuat.',
                'data'    => $booking,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function getDataById(int $id): JsonResponse
    {
        try {
            $booking = $this->bookingService->getById($id);

            return response()->json([
                'success' => true,
                'message' => 'Detail booking berhasil diambil.',
                'data'    => $booking,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Booking tidak ditemukan.',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function getAllBooking(): JsonResponse
    {
        $getAllBooking = $this->bookingService->getAllBooking();

        return response()->json([
            'success' => true,
            'message' => 'Data Booking Berhasil Diambil.',
            'data'    => $getAllBooking,
        ]);
    }

    public function getPaidBooking(): JsonResponse
    {
        $getAllDataPaidBooking = $this->bookingService->getAllPaidBooking();

        return response()->json([
            'success' => true,
            'message' => 'Data Booking Dengan Status Paid Berhasil Diambil.',
            'data'    => $getAllDataPaidBooking,
        ]);
    }

    public function getPendingBooking(): JsonResponse
    {
        $getAllDataPendingBooking = $this->bookingService->getAllPendingBooking();

        return response()->json([
            'success' => true,
            'message' => 'Data Booking Dengan Status Pending Berhasil Diambil.',
            'data'    => $getAllDataPendingBooking,
        ]);
    }

    public function getCancelledBooking(): JsonResponse
    {
        $getAllDataCancelledBooking = $this->bookingService->getAllCancelledBooking();

        return response()->json([
            'success' => true,
            'message' => 'Data Booking Dengan Status Cancel Berhasil Diambil.',
            'data'    => $getAllDataCancelledBooking,
        ]);
    }

    public function getExpiredBooking(): JsonResponse
    {
        $getAllDataExpiredBooking = $this->bookingService->getAllExpiredBooking();

        return response()->json([
            'success' => true,
            'message' => 'Data Booking Dengan Status Expired Berhasil Diambil.',
            'data'    => $getAllDataExpiredBooking,
        ]);
    }

    public function pay(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'method' => 'nullable|in:BANK_TRANSFER,CASH,CREDIT_CARD,E_WALLET',
        ]);

        try {
            $booking = $this->bookingService->payBooking(
                $id,
                $request->input('method', 'BANK_TRANSFER')
            );

            return response()->json([
                'success' => true,
                'message' => 'Pembayaran berhasil dikonfirmasi.',
                'data'    => $booking,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }


    public function cancel(int $id): JsonResponse
    {
        try {
            $booking = $this->bookingService->cancelBooking($id);

            return response()->json([
                'success' => true,
                'message' => 'Booking berhasil dibatalkan.',
                'data'    => $booking,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
