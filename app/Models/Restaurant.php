<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Restaurant extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $fillable = [
        'name',
        'capacity',
        'opening_time',
        'closing_time',
        'contact_number',
        'cuisine_type',
        'approval_status',
        'location',
        'partner_id'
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
