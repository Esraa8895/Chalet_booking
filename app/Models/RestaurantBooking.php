<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RestaurantBooking extends Model
{
    use HasFactory;
    protected $fillable = [
    'restaurant_id',
    'booking_id',
    'booking_date',
    'booking_time',
    'number_of_people',
    'table_number',
    ];
    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function restaurant()
    {
        return $this->belongsTo(Restaurant::class);
    }

     public function payments()
    {
        return $this->hasMany(Payment::class, 'booking_id')
                    ->where('booking_type', 'restaurant');
    }
}
