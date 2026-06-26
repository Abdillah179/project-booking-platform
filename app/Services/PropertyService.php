<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;


class PropertyService
{

    // Create Data Property

    public function create(array $data): Property
    {
        return Property::create($data);
    }

    // Get Data Property
    public function getAllProperty(array $filters = []): array
    {
        $limit  = isset($filters['limit']) ? (int) $filters['limit'] : 10;
        $cursor = $filters['cursor'] ?? null;

        $query = Property::query();

        if (!empty($filters['city'])) {
            $query->where('city', $filters['city']);
        }

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['minRating'])) {
            $query->where('rating', '>=', $filters['minRating']);
        }

        if (!empty($filters['maxPrice']) || !empty($filters['minCapacity'])) {
            $query->whereHas('rooms', function ($q) use ($filters) {
                if (!empty($filters['maxPrice'])) {
                    $q->where('price_per_night', '<=', $filters['maxPrice']);
                }
                if (!empty($filters['minCapacity'])) {
                    $q->where('capacity', '>=', $filters['minCapacity']);
                }
            });
        }

        if (!empty($filters['checkInDate']) && !empty($filters['checkOutDate'])) {
            $query->whereHas('rooms', function ($q) use ($filters) {
                $q->where('available_unit', '>', 0)
                    ->whereDoesntHave('bookings', function ($bq) use ($filters) {
                        $bq->whereIn('status', ['PENDING', 'PAID'])
                            ->where('check_in_date', '<', $filters['checkOutDate'])
                            ->where('check_out_date', '>', $filters['checkInDate']);
                    });
            });
        }

        if ($cursor) {
            $query->where('id', '>', $cursor);
        }

        $properties = $query->with(['rooms'])
            ->orderBy('id', 'asc')
            ->limit($limit + 1)
            ->get();

        $hasNextPage = $properties->count() > $limit;

        if ($hasNextPage) {
            $properties = $properties->take($limit);
        }

        $nextCursor = $hasNextPage ? $properties->last()->id : null;

        return [
            'data'        => $properties->values(),
            'nextCursor'  => $nextCursor,
            'hasNextPage' => $hasNextPage,
        ];
    }

    public function getDataById(int $id): Property
    {
        $property = Property::with('rooms')->where('id', $id)->first();

        if (!$property) {

            throw new \Exception('Property tidak ditemukan.');
        }

        return $property;
    }

    public function updateProperty(int $id, array $data): Property
    {
        $property = Property::where('id', $id)->first();

        if (!$property) {

            throw new \Exception('Property tidak ditemukan.');
        }

        $property->update($data);
        $property->load('rooms');
        return $property;
    }

    public function deleteProperty(int $id): void
    {
        $getDataProperty = Property::findOrFail($id);

        $getDataRoomsId = Room::where('property_id', $getDataProperty->id)->pluck('id')->toArray();

        if (!empty($getDataRoomsId)) {

            $cekDataBooking = Booking::whereIn('room_id', $getDataRoomsId)->exists();

            if ($cekDataBooking) {

                throw new \Exception(
                    'Property tidak dapat dihapus karena masih ada data booking.'
                );
            }
        }

        DB::transaction(function () use ($getDataProperty) {
            $getDataProperty->delete();
        });
    }
}
