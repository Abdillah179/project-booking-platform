<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PropertySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now =  Carbon::now('Asia/Jakarta');

        $properties = [
            [
                'name'       => 'Hotel Bintang Nusantara',
                'city'       => 'Jakarta',
                'address'    => 'Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta',
                'type'       => 'HOTEL',
                'rating'     => 4.5,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name'       => 'Villa Bukit Indah',
                'city'       => 'Bandung',
                'address'    => 'Jl. Dago Pakar No. 45, Bandung, Jawa Barat',
                'type'       => 'VILLA',
                'rating'     => 4.8,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name'       => 'Apartment Grand Residence',
                'city'       => 'Surabaya',
                'address'    => 'Jl. Pemuda No. 78, Surabaya, Jawa Timur',
                'type'       => 'APARTMENT',
                'rating'     => 4.2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name'       => 'Guest House Melati',
                'city'       => 'Yogyakarta',
                'address'    => 'Jl. Malioboro No. 56, Yogyakarta, DIY',
                'type'       => 'GUEST_HOUSE',
                'rating'     => 4.0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name'       => 'Hotel Pantai Indah',
                'city'       => 'Bali',
                'address'    => 'Jl. Legian No. 99, Kuta, Bali',
                'type'       => 'HOTEL',
                'rating'     => 4.7,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name'       => 'Villa Sawah Ubud',
                'city'       => 'Bali',
                'address'    => 'Jl. Raya Ubud No. 12, Ubud, Bali',
                'type'       => 'VILLA',
                'rating'     => 4.9,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name'       => 'Apartment City View',
                'city'       => 'Jakarta',
                'address'    => 'Jl. Thamrin No. 200, Jakarta Pusat, DKI Jakarta',
                'type'       => 'APARTMENT',
                'rating'     => 4.3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name'       => 'Hotel Gunung Mas',
                'city'       => 'Malang',
                'address'    => 'Jl. Ijen No. 34, Malang, Jawa Timur',
                'type'       => 'HOTEL',
                'rating'     => 4.1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name'       => 'Guest House Cempaka',
                'city'       => 'Bandung',
                'address'    => 'Jl. Cihampelas No. 67, Bandung, Jawa Barat',
                'type'       => 'GUEST_HOUSE',
                'rating'     => 3.9,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name'       => 'Villa Tepi Danau',
                'city'       => 'Medan',
                'address'    => 'Jl. Samosir No. 8, Danau Toba, Sumatera Utara',
                'type'       => 'VILLA',
                'rating'     => 4.6,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        ];

        DB::table('properties')->insert($properties);

        $idProperty = DB::table('properties')->orderBy('id')->pluck('id');

        $rooms = [];

        $roomData = [
            [
                ['name' => 'Deluxe Room', 'capacity' => 2, 'price' => 850000, 'total' => 10, 'available' => 8],
                ['name' => 'Suite Room',  'capacity' => 4, 'price' => 1500000, 'total' => 5, 'available' => 3],
            ],
            [
                ['name' => 'Villa Standard', 'capacity' => 4, 'price' => 1200000, 'total' => 6, 'available' => 5],
                ['name' => 'Villa Premium',  'capacity' => 6, 'price' => 2000000, 'total' => 3, 'available' => 2],
            ],
            [
                ['name' => 'Studio Unit',    'capacity' => 2, 'price' => 600000,  'total' => 15, 'available' => 12],
                ['name' => '2 Bedroom Unit', 'capacity' => 4, 'price' => 1100000, 'total' => 8,  'available' => 6],
            ],
            [
                ['name' => 'Kamar Standar', 'capacity' => 2, 'price' => 350000, 'total' => 8, 'available' => 7],
                ['name' => 'Kamar Deluxe',  'capacity' => 3, 'price' => 500000, 'total' => 4, 'available' => 4],
            ],
            [
                ['name' => 'Superior Room',    'capacity' => 2, 'price' => 950000,  'total' => 12, 'available' => 10],
                ['name' => 'Ocean View Suite', 'capacity' => 4, 'price' => 1800000, 'total' => 4,  'available' => 2],
            ],
            [
                ['name' => 'Private Pool Villa', 'capacity' => 2, 'price' => 2500000, 'total' => 4, 'available' => 3],
                ['name' => 'Family Villa',        'capacity' => 6, 'price' => 3500000, 'total' => 2, 'available' => 2],
            ],
            [
                ['name' => 'Studio Apartment',      'capacity' => 2, 'price' => 700000,  'total' => 20, 'available' => 15],
                ['name' => 'Executive Apartment',   'capacity' => 3, 'price' => 1200000, 'total' => 10, 'available' => 8],
            ],
            [
                ['name' => 'Standard Room',  'capacity' => 2, 'price' => 450000, 'total' => 10, 'available' => 9],
                ['name' => 'Mountain Suite', 'capacity' => 4, 'price' => 900000, 'total' => 4,  'available' => 3],
            ],
            [
                ['name' => 'Kamar Single', 'capacity' => 1, 'price' => 250000, 'total' => 6, 'available' => 5],
                ['name' => 'Kamar Double', 'capacity' => 2, 'price' => 400000, 'total' => 6, 'available' => 4],
            ],
            [
                ['name' => 'Lakeside Villa',        'capacity' => 4, 'price' => 1800000, 'total' => 5, 'available' => 4],
                ['name' => 'Premium Lakeside Villa', 'capacity' => 6, 'price' => 2800000, 'total' => 3, 'available' => 2],
            ]
        ];

        foreach ($idProperty as $index => $propertyId) {
            foreach ($roomData[$index] as $room) {
                $rooms[] = [
                    'property_id' => $propertyId,
                    'name' => $room['name'],
                    'capacity' => $room['capacity'],
                    'price_per_night' => $room['price'],
                    'total_unit'     => $room['total'],
                    'available_unit' => $room['available'],
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ];
            }
        }

        DB::table('rooms')->insert($rooms);
    }
}
