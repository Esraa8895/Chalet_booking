<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Trip extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;
    protected $fillable = [
        'name',
        'description',
        'trip_type',
        'duration',
        'price',
        'start_date',
        'end_date',
        'capacity',
        'approval_status',
        'partner_id',
        'location'
    ];
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images')->useDisk('public');
    }

    
     public function partner()
    {
        return $this->belongsTo(User::class, 'partner_id');
    }

        public function reviews()
{
    return $this->morphMany(Review::class, 'reviewable');
}
}
