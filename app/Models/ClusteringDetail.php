<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClusteringDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'clustering_result_id',
        'campaign_id',
        'cluster_label',
        'cluster_name',
        'distance_to_centroid',
        'features_values',
        'action_recommendation',
    ];

    protected $casts = [
        'cluster_label' => 'integer',
        'distance_to_centroid' => 'decimal:4',
        'features_values' => 'array',
    ];

    public function clusteringResult(): BelongsTo
    {
        return $this->belongsTo(ClusteringResult::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }
}

