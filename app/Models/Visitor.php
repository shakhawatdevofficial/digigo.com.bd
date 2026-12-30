<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One browser that opened the website, identified by a long-lived cookie.
 */
class Visitor extends Model
{
    /** Minutes without a page view before a visitor stops counting as online */
    public const ONLINE_MINUTES = 5;

    public const DIRECT = 'Direct';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'keeps_cookie' => 'boolean',
            'page_views' => 'integer',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pageViews(): HasMany
    {
        return $this->hasMany(VisitorPageView::class);
    }

    public function getIsOnlineAttribute(): bool
    {
        return $this->last_seen_at->gte(now()->subMinutes(self::ONLINE_MINUTES));
    }

    public function getLocationAttribute(): string
    {
        return implode(' · ', array_filter([$this->country, $this->city])) ?: 'Unknown location';
    }

    public function getDeviceIconAttribute(): string
    {
        return match ($this->device) {
            'mobile' => 'fa-solid fa-mobile-screen',
            'tablet' => 'fa-solid fa-tablet-screen-button',
            default => 'fa-solid fa-desktop',
        };
    }
}
