<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdPerformance extends Model
{
    use HasFactory;

    protected $fillable = [
        'campaign_id',
        'platform_id',
        'report_date',
        'actual_spend',
        'impressions',
        'clicks',
        'orders',
        'revenue',
        'notes',
    ];

    protected $casts = [
        'report_date' => 'date',
        'actual_spend' => 'decimal:2',
        'revenue' => 'decimal:2',
        'impressions' => 'integer',
        'clicks' => 'integer',
        'orders' => 'integer',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class);
    }

    // Calculated metrics
    public function getCtrAttribute(): float
    {
        return $this->impressions > 0 ? round(($this->clicks / $this->impressions) * 100, 2) : 0.0;
    }

    public function getCpcAttribute(): float
    {
        return $this->clicks > 0 ? round($this->actual_spend / $this->clicks, 2) : 0.0;
    }

    public function getRoasAttribute(): float
    {
        return $this->actual_spend > 0 ? round($this->revenue / $this->actual_spend, 2) : 0.0;
    }

    public function getCprAttribute(): float
    {
        return $this->orders > 0 ? round($this->actual_spend / $this->orders, 2) : 0.0;
    }

    public function getConversionRateAttribute(): float
    {
        return $this->clicks > 0 ? round(($this->orders / $this->clicks) * 100, 2) : 0.0;
    }
}

