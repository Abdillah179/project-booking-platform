<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreatePropertyRequest;
use App\Http\Requests\UpdatePropertyRequest;
use App\Services\PropertyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PropertyController
{
    public function __construct(private PropertyService $propertyService) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only([
            'city',
            'type',
            'minRating',
            'maxPrice',
            'minCapacity',
            'checkInDate',
            'checkOutDate',
            'limit',
            'cursor',
        ]);

        $result = $this->propertyService->getAllProperty($filters);

        return response()->json([
            'success'     => true,
            'message'     => 'Data property berhasil diambil.',
            'data'        => $result['data'],
            'nextCursor'  => $result['nextCursor'],
            'hasNextPage' => $result['hasNextPage'],
        ]);
    }

    public function create(CreatePropertyRequest $request): JsonResponse
    {

        $property = $this->propertyService->create(
            $request->validated()
        );

        return response()->json(
            [
                'success' => true,
                'message' => 'Property berhasil dibuat.',
                'data'    => $property,
            ],
            201
        );
    }

    public function update(UpdatePropertyRequest $request, int $id): JsonResponse
    {

        $property = $this->propertyService->updateProperty(
            $id,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Property berhasil diupdate.',
            'data'    => $property,
        ]);
    }

    public function delete(int $id): JsonResponse
    {

        try {
            $this->propertyService->deleteProperty($id);

            return response()->json([
                'success' => true,
                'message' => 'Property berhasil dihapus.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function getData(int $data): JsonResponse
    {
        $getDataProperty = $this->propertyService->getDataById($data);

        return response()->json([
            'success' => true,
            'message' => 'Detail property berhasil diambil.',
            'data'    => $getDataProperty,
        ]);
    }
}
