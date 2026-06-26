<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\BookingController;

// Property 

Route::get('/properties', [PropertyController::class, 'index']);
Route::get('/properties/{id}', [PropertyController::class, 'getData']);
Route::post('/properties', [PropertyController::class, 'create']);
Route::put('/properties/{id}', [PropertyController::class, 'update']);
Route::patch('/properties/{id}', [PropertyController::class, 'update']);
Route::delete('/properties/{id}', [PropertyController::class, 'delete']);


// Room
Route::get('/rooms', [RoomController::class, 'index']);
Route::post('/properties/{propertyId}/rooms', [RoomController::class, 'createDataRoom']);
Route::get('/properties/{propertyId}/rooms/{roomId}', [RoomController::class, 'getDataRoomByIdPropertyAndIdRoom']);
Route::put('/properties/{propertyId}/rooms/{roomId}', [RoomController::class, 'updateRoomByIdPropertyAndIdRoom']);
Route::patch('/properties/{propertyId}/rooms/{roomId}', [RoomController::class, 'updateRoomByIdPropertyAndIdRoom']);
Route::delete('/properties/{propertyId}/rooms/{roomId}', [RoomController::class, 'deleteRoomByIdPropertyAndIdRoom']);
Route::delete('/rooms/{roomId}', [RoomController::class, 'deleteRoom']);
Route::get('/rooms/properties/{propertyId}', [RoomController::class, 'getDataRoomByIdProperty']);
Route::get('/rooms/{roomId}', [RoomController::class, 'getDataRoomByIdRoom']);
Route::put('/rooms/update/{roomId}', [RoomController::class, 'updateRoom']);
Route::patch('/rooms/update/{roomId}', [RoomController::class, 'updateRoom']);


// Booking
Route::post('/bookings', [BookingController::class, 'createBooking']);
Route::get('/bookings/{id}', [BookingController::class, 'getDataById']);
Route::patch('/bookings/{id}/pay', [BookingController::class, 'pay']);
Route::patch('/bookings/{id}/cancel', [BookingController::class, 'cancel']);
Route::get('/bookingsAll', [BookingController::class, 'getAllBooking']);
Route::get('/bookingsPaid', [BookingController::class, 'getPaidBooking']);
Route::get('/bookingsPending', [BookingController::class, 'getPendingBooking']);
Route::get('/bookingsCancelled', [BookingController::class, 'getCancelledBooking']);
Route::get('/bookingsExpired', [BookingController::class, 'getExpiredBooking']);
