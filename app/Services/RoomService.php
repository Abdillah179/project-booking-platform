<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class RoomService
{

    public function create(int $id, array $data): Room
    {
        $getDataPropertyById = Property::where('id', $id)->first();

        if (!$getDataPropertyById) {

            throw new \Exception('Property tidak ditemukan.');
        }

        return Room::create(array_merge($data, [
            'property_id' => $getDataPropertyById->id
        ]));
    }

    public function getDataRoomByIdProperty(int $id): Collection
    {
        $getDataPropertyById = Property::where('id', $id)->first();

        if (!$getDataPropertyById) {

            throw new \Exception('Property tidak ditemukan.');
        }

        return Room::with('property')->where('property_id', $getDataPropertyById->id)->get();
    }

    public function getDataRoomByIdRoom(int $id): Room
    {
        $getDataRoom = Room::with('property')->where('id', $id)->first();

        if (!$getDataRoom) {

            throw new \Exception('Room Tidak Ditemukan');
        }

        return $getDataRoom;
    }

    public function getDataRoomByIdPropertyAndIdRoom(int $propertyId, int $roomId): Room
    {
        $getDataPropertyById = Property::where('id', $propertyId)->first();

        if (!$getDataPropertyById) {

            throw new \Exception('Property tidak ditemukan.');
        }

        return Room::with('property')->where('property_id', $getDataPropertyById->id)
            ->findOrFail($roomId);
    }

    public function update(int $id, array $data): Room
    {
        $getRoom = Room::where('id', $id)->first();

        if (!$getRoom) {

            throw new \Exception('Room Tidak Ditemukan');
        }

        // Validasi available_unit tidak boleh melebihi total_unit
        $newTotalUnit     = $data['total_unit'] ?? $getRoom->total_unit;
        $newAvailableUnit = $data['available_unit'] ?? $getRoom->available_unit;

        if ($newAvailableUnit > $newTotalUnit) {
            throw new \Exception(
                'Available unit tidak boleh melebihi total unit.'
            );
        }

        $getRoom->update($data);
        return $getRoom->fresh();
    }

    public function updateRoomByIdPropertyAndIdRoom(int $propertyId, int $roomId, array $data): Room
    {
        $checkDataProperty = Property::where('id', $propertyId)->first();

        if (!$checkDataProperty) {

            throw new \Exception('Property Tidak Ditemukan');
        }

        $getRoomData = Room::where('property_id', $checkDataProperty->id)
            ->findOrFail($roomId);

        // Validasi available_unit tidak boleh melebihi total_unit
        $newTotalUnit     = $data['total_unit'] ?? $getRoomData->total_unit;
        $newAvailableUnit = $data['available_unit'] ?? $getRoomData->available_unit;

        if ($newAvailableUnit > $newTotalUnit) {
            throw new \Exception(
                'Available unit tidak boleh melebihi total unit.'
            );
        }

        $getRoomData->update($data);
        return $getRoomData->fresh();
    }

    public function delete(int $id): void
    {
        $roomGet = Room::where('id', $id)->first();

        if (!$roomGet) {

            throw new \Exception('Room Tidak Ditemukan');
        }

        $cekBooking = Booking::where('room_id', $roomGet->id)
            ->whereIn('status', ['PENDING', 'PAID', 'CANCELLED', 'EXPIRED'])->exists();

        if ($cekBooking) {

            throw new \Exception(
                'Room tidak dapat dihapus karena masih ada data booking.'
            );
        }

        DB::transaction(function () use ($roomGet) {
            $roomGet->delete();
        });
    }

    public function deleteRoomByIdPropertyAndIdRoom(int $propertyId, int $roomId): void
    {
        $propertyGet = Property::where('id', $propertyId)->first();

        if (!$propertyGet) {

            throw new \Exception('Property Tidak Ditemukan');
        }

        $room = Room::where('property_id', $propertyGet->id)
            ->findOrFail($roomId);

        $cekBooking = Booking::where('room_id', $room->id)
            ->whereIn('status', ['PENDING', 'PAID', 'CANCELLED', 'EXPIRED'])->exists();

        if ($cekBooking) {

            throw new \Exception(
                'Room tidak dapat dihapus karena masih ada data booking.'
            );
        }

        DB::transaction(function () use ($room) {
            $room->delete();
        });
    }

    public function getAllRoom(): Collection
    {
        return Room::with('property')->get();
    }
}
