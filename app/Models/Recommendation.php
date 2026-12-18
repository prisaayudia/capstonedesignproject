<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Recommendation extends Model
{
    use HasFactory;

    protected $fillable = [
        'clustering_result_id',
        'campaign_id',
        'platform_id',
        'period_start',
        'period_end',
        'health_score',
        'status',
        'action_title',
        'priority',
        'confidence',
        'cluster_label',
        'cluster_name',
        'kpi_evidence',
        'narrative',
        'narrative_source',
        'rule_version',
        'is_latest',
        'computed_at',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'health_score' => 'integer',
        'cluster_label' => 'integer',
        'kpi_evidence' => 'array',
        'is_latest' => 'boolean',
        'computed_at' => 'datetime',
    ];

    public function clusteringResult(): BelongsTo
    {
        return $this->belongsTo(ClusteringResult::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class);
    }

    public function feedbacks(): HasMany
    {
        return $this->hasMany(RecommendationFeedback::class)->latest('decided_at');
    }

    public function latestFeedback(): HasOne
    {
        return $this->hasOne(RecommendationFeedback::class)->latestOfMany('decided_at');
    }
}

