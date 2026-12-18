<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessParam extends Model
{
    use HasFactory;

    protected $fillable = [
        'platform_id',
        'commission_rate',
        'hpp_rate',
        'roas_breakeven',
        'min_spend_threshold',
        'min_clicks_threshold',
        'min_impressions_threshold',
        'weights',
    ];

    protected $casts = [
        'commission_rate' => 'float',
        'hpp_rate' => 'float',
        'roas_breakeven' => 'float',
        'min_spend_threshold' => 'float',
        'min_clicks_threshold' => 'integer',
        'min_impressions_threshold' => 'integer',
        'weights' => 'array',
    ];

    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class);
    }

    public static function defaultWeights(): array
    {
        return [
            'roas_ratio' => 0.40,
            'roi' => 0.25,
            'cpa_rel' => 0.15,
            'ctr' => 0.10,
            'trend' => 0.10,
        ];
    }
}

