<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Illuminate\Database\Eloquent\SoftDeletes;

class Chalet extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia ;

    protected $fillable = [
        'name',
        'description',
        'price_per_night',
        'capacity',
        'location',
        'availability_status',
        'approval_status',
        'owner_id',
        'longitude',
        'latitude'
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images')->useDisk('public');
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

     public function bookings()
    {
        return $this->belongsToMany(Booking::class, 'chalet_bookings')
                    ->withPivot(['start_date', 'end_date'])
                    ->withTimestamps();
    }

        public function reviews()
{
    return $this->morphMany(Review::class, 'reviewable');
}

public function features()
{
    return $this->belongsToMany(Feature::class, 'chalet_features', 'chalet_id', 'feature_id');
}

}
