<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TripBooking extends Model
{
    use HasFactory;
    protected $fillable = [
        'trip_id',
        'booking_id',
        'number_of_participants',
    ];

    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }


    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }


    public function payments()
    {
        return $this->hasMany(Payment::class, 'booking_id')
                    ->where('booking_type', 'trip');
    }
}




