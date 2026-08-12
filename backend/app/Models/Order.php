<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'wash_center_id', 'employee_id', 'customer_id', 'vehicle_id',
        'status', 'total_cost', 'notes', 'photos_before', 'photos_after',
        'rating', 'review'
    ];

    public function services()
    {
        return $this->belongsToMany(Service::class, 'order_service')->withPivot('price_at_time')->withTimestamps();
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function washCenter()
    {
        return $this->belongsTo(WashCenter::class);
    }
}
