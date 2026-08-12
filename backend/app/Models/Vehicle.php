<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = ['plate_number', 'make', 'model'];

    public function customers()
    {
        return $this->belongsToMany(User::class, 'customer_vehicle')->withTimestamps();
    }
}
