<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Platform extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'badge_color',
        'bg_color',
        'icon',
        'status',
    ];

    public function getLogoAttribute(): string
    {
        return match (strtolower($this->code ?? '')) {
            'gofood' => asset('images/logo-gofood.jpeg'),
            'grabfood' => asset('images/logo-grabfood.png'),
            'shopeefood' => asset('images/logo-shopeefood.jpeg'),
            default => asset('images/logo-gofood.jpeg'),
        };
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    public function adPerformances(): HasMany
    {
        return $this->hasMany(AdPerformance::class);
    }
}

