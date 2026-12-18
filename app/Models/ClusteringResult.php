<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClusteringResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'run_at',
        'k_value',
        'features_used',
        'inertia',
        'silhouette_score',
        'total_campaigns',
        'clusters_summary',
        'elbow_scores',
        'ml_recommendations',
        'is_latest',
        'notes',
    ];

    protected $casts = [
        'run_at' => 'datetime',
        'k_value' => 'integer',
        'features_used' => 'array',
        'clusters_summary' => 'array',
        'elbow_scores' => 'array',
        'ml_recommendations' => 'array',
        'inertia' => 'decimal:4',
        'silhouette_score' => 'decimal:4',
        'total_campaigns' => 'integer',
        'is_latest' => 'boolean',
    ];

    public function details(): HasMany
    {
        return $this->hasMany(ClusteringDetail::class);
    }
}

