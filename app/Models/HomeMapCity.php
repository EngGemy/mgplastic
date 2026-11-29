<?php

namespace App\Models;

use App\Services\HomePageService;
use Illuminate\Database\Eloquent\Model;

class HomeMapCity extends Model
{
    protected $fillable = [
        'name', 'kind', 'text', 'lng', 'lat',
        'is_hub', 'is_small', 'anchor', 'dx', 'dy',
        'sort_order', 'is_active',
    ];

    protected $casts = [
        'lng' => 'float',
        'lat' => 'float',
        'is_hub' => 'boolean',
        'is_small' => 'boolean',
        'dx' => 'integer',
        'dy' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => HomePageService::forget());
        static::deleted(fn () => HomePageService::forget());
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
