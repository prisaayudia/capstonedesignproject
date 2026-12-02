<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportArchive extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_name',
        'document_code',
        'category',
        'period_data',
        'created_by',
        'file_size',
        'format',
        'generated_at',
        'status',
    ];

    protected $casts = [
        'generated_at' => 'datetime',
    ];
}

