<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cluster extends Model
{
    use HasFactory;
     protected $fillable = [
    'cuisine_type',
    'trip_preferences',
    'chalet_features',
    'avg_chalet_price',
    'longitude',
    'latitude'
     ];

     protected $casts = [
    'chalet_features' => 'array',
    'trip_preferences' => 'array',
    'cuisine_type' => 'array',
];
      public function user()
    {
        return $this->hasMany(User::class);
    }
     public function chalets()
    {
        return $this->hasMany(Chalet::class);
    }
}
