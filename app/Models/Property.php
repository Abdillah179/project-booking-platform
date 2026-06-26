<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Property extends Model
{
    protected $table = "properties";

    protected $fillable = [
        'name',
        'city',
        'address',
        'type',
        'rating',
    ];

    public function rooms()
    {
        return $this->hasMany(Room::class, 'property_id', 'id');
    }
}
