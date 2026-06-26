<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateRoomRequest;
use App\Http\Requests\UpdateRoomRequest;
use App\Services\RoomService;
use Illuminate\Http\JsonResponse;

class RoomController
{

    public function __construct(private RoomService $roomService) {}


    public function index(): JsonResponse
    {

        $rooms = $this->roomService->getAllRoom();

        return response()->json([
            'success' => true,
            'message' => 'Data room berhasil diambil.',
            'data'    => $rooms,
        ]);
    }

    public function getDataRoomByIdProperty(int $id): JsonResponse
    {
        $dataRoom = $this->roomService->getDataRoomByIdProperty($id);

        return response()->json([
            'success' => true,
            'message' => 'Data room berhasil diambil.',
            'data'    => $dataRoom,
        ]);
    }

    public function getDataRoomByIdRoom(int $id): JsonResponse
    {
        $getDataRoom = $this->roomService->getDataRoomByIdRoom($id);

        return response()->json([
            'success' => true,
            'message' => 'Data room berhasil diambil.',
            'data'    => $getDataRoom,
        ]);
    }

    public function getDataRoomByIdPropertyAndIdRoom(int $propertyId, int $roomId): JsonResponse
    {
        $getRoomData = $this->roomService->getDataRoomByIdPropertyAndIdRoom($propertyId, $roomId);

        return response()->json([
            'success' => true,
            'message' => 'Data room berhasil diambil.',
            'data'    => $getRoomData,
        ]);
    }

    public function createDataRoom(CreateRoomRequest $request, int $id): JsonResponse
    {
        $room = $this->roomService->create(
            $id,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Room berhasil dibuat.',
            'data'    => $room,
        ], 201);
    }

    public function updateRoom(UpdateRoomRequest $request, int $id): JsonResponse
    {
        try {

            $updateRoom = $this->roomService->update(
                $id,
                $request->validated()
            );

            return response()->json([
                'success' => true,
                'message' => 'Room berhasil diupdate.',
                'data'    => $updateRoom,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function updateRoomByIdPropertyAndIdRoom(UpdateRoomRequest $request, int $propertyId, int $roomId): JsonResponse
    {
        try {

            $roomUpdate = $this->roomService->updateRoomByIdPropertyAndIdRoom(
                $propertyId,
                $roomId,
                $request->validated()
            );

            return response()->json([
                'success' => true,
                'message' => 'Room berhasil diupdate.',
                'data'    => $roomUpdate,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function deleteRoom(int $id): JsonResponse
    {
        try {

            $this->roomService->delete($id);

            return response()->json([
                'success' => true,
                'message' => 'Room berhasil dihapus.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function deleteRoomByIdPropertyAndIdRoom(int $propertyId, int $roomId): JsonResponse
    {
        try {

            $this->roomService->deleteRoomByIdPropertyAndIdRoom($propertyId, $roomId);

            return response()->json([
                'success' => true,
                'message' => 'Room berhasil dihapus.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
