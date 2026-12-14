<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'sms_campaign_id',
        'phone_number',
        'message',
        'csms_id',
        'reference_id',
        'status',
        'response_details',
        'sent_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'sent_at' => 'datetime',
        'response_details' => 'array',
    ];

    /**
     * Get the associated campaign.
     *
     * @return BelongsTo<SmsCampaign, SmsLog>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(SmsCampaign::class, 'sms_campaign_id');
    }
}

