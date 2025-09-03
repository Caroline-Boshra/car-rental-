<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Car extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'main_image',
        'color',
        'brand',
        'model',
        'price_per_day',
        'available',
        'year',
        'category_id',
    ];
    protected $appends = ['price_with_currency', 'average_rating'];

    public function getPriceWithCurrencyAttribute()
    {
        return '$' . $this->price_per_day;
    }
    
    public function images()
    {
        return $this->hasMany(CarImage::class);
    }
    
    public function category()
    {
        return $this->belongsTo(Category::class);
    }
    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews() {
        return $this->hasMany(Review::class);
    }
   

    public function getAverageRatingAttribute()
    {
        $avg = $this->reviews()->avg('rating');
        return $avg ? round((float)$avg, 1) : 0.0;
    }




}