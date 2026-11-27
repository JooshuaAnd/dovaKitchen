<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RfmSegmentCriterion extends Model
{
    protected $table = 'rfm_segment_criteria';

    protected $fillable = [
        'segment_name',
        'behavior_label',
        'description',
        'account_age_days',
        'inactive_days',
        'min_frequency',
        'min_monetary',
        'badge_color',
        'crm_recommendation',
    ];

    protected $casts = [
        'account_age_days' => 'integer',
        'inactive_days' => 'integer',
        'min_frequency' => 'integer',
        'min_monetary' => 'decimal:2',
    ];
}
