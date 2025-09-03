<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'full_name',
        'date_from',
        'date_to',
        'email',
        'phone',
        'total_price',
        'status',
        'user_id',
        'car_id',
        'id_card',
        'driving_license',
    ];
    protected $hidden = [
        'id_card',
        'driving_license',
    ];

    
    protected $appends = [
        'id_card_url',
        'driving_license_url',
    ];
    public function getIdCardUrlAttribute()
    {
        return $this->id_card ? asset('storage/' . $this->id_card) : null;
    }

    public function getDrivingLicenseUrlAttribute()
    {
        return $this->driving_license ? asset('storage/' . $this->driving_license) : null;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    
    public function car()
    {
        return $this->belongsTo(Car::class);
    }
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

}