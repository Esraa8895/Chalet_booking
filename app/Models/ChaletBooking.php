<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChaletBooking extends Model
{
    use HasFactory;
    protected $fillable = [
        'chalet_id',
        'booking_id',
        'start_date',
        'end_date',
        'number_of_participants',
    ];

    public function chalet()
    {
        return $this->belongsTo(Chalet::class);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'booking_id')
                    ->where('booking_type', 'chalet');
    }
}

