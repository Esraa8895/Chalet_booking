<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;
   protected $fillable = [
        'user_id',
        'booking_date',
        'total_amount',
        'status',
        'payment_status',
    ];
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function payments()
    {
        return $this->hasMany(Payment::class, 'booking_id');
    }

   public function chalets()
    {
        return $this->belongsToMany(Chalet::class, 'chalet_bookings')
                    ->withPivot(['start_date', 'end_date'])
                    ->withTimestamps();
    }
    public function restaurantBookings()
{
    return $this->hasMany(RestaurantBooking::class, 'booking_id');
}
    public function tripBookings()
{
    return $this->hasMany(tripBooking::class, 'booking_id');
}

// App\Models\Booking.php

public function chaletBookings()
{
    return $this->hasMany(\App\Models\ChaletBooking::class, 'booking_id');
}

}
