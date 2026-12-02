<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Campaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'platform_id',
        'campaign_code',
        'name',
        'product_menu',
        'objective',
        'target_audience',
        'search_query',
        'start_date',
        'end_date',
        'budget',
        'status',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'budget' => 'decimal:2',
    ];

    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class);
    }

    public function adPerformances(): HasMany
    {
        return $this->hasMany(AdPerformance::class);
    }

    public function clusteringDetails(): HasMany
    {
        return $this->hasMany(ClusteringDetail::class);
    }

    public function latestClusteringDetail(): HasOne
    {
        return $this->hasOne(ClusteringDetail::class)->latestOfMany();
    }
}

