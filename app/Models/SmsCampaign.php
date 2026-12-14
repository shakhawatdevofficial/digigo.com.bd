<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SmsCampaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'recipient_type',
        'message',
        'total_recipients',
        'sent_count',
        'failed_count',
        'status',
    ];

    /**
     * Get logs related to this SMS campaign.
     *
     * @return HasMany<SmsLog>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(SmsLog::class);
    }
}

