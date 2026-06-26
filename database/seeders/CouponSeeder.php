<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CouponSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = Carbon::now('Asia/Jakarta');

        DB::table('coupons')->insert([
            [
                'code'            => 'NEWUSER10',
                'type'            => 'percentage',
                'value'           => 10,
                'max_discount'    => 100000,
                'min_transaction' => 500000,
                'is_active'       => true,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'code'            => 'STAYCATION50',
                'type'            => 'flat',
                'value'           => 50000,
                'max_discount'    => null,
                'min_transaction' => 300000,
                'is_active'       => true,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'code'            => 'CGHYUI12389',
                'type'            => 'percentage',
                'value'           => 10,
                'max_discount'    => 200000,
                'min_transaction' => 600000,
                'is_active'       => true,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'code'            => 'UINBAGHT679',
                'type'            => 'flat',
                'value'           => 60000,
                'max_discount'    => null,
                'min_transaction' => 400000,
                'is_active'       => true,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'code'            => 'JIBCAGTY12678',
                'type'            => 'percentage',
                'value'           => 10,
                'max_discount'    => 300000,
                'min_transaction' => 700000,
                'is_active'       => true,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'code'            => 'NBHUYIKNV989173',
                'type'            => 'flat',
                'value'           => 70000,
                'max_discount'    => null,
                'min_transaction' => 400000,
                'is_active'       => true,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'code'            => 'YUNCBHQH7812',
                'type'            => 'percentage',
                'value'           => 10,
                'max_discount'    => 400000,
                'min_transaction' => 800000,
                'is_active'       => true,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'code'            => 'UVYEBJBBJQ89812',
                'type'            => 'flat',
                'value'           => 80000,
                'max_discount'    => null,
                'min_transaction' => 500000,
                'is_active'       => true,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'code'            => 'TYIUQIIWNI87183',
                'type'            => 'percentage',
                'value'           => 10,
                'max_discount'    => 500000,
                'min_transaction' => 900000,
                'is_active'       => true,
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
        ]);
    }
}
