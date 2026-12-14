<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BroadcastCampaign extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'channel',
        'target_audience',
        'title',
        'short_description',
        'description',
        'product_ids',
        'email_delay',
        'action_url',
        'recipients_count',
        'sent_count',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'product_ids' => 'array',
            'recipients_count' => 'integer',
            'sent_count' => 'integer',
        ];
    }

    /**
     * User/Admin who authored this campaign.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Retrieve associated promotional products.
     *
     * @return Collection<int, Product>
     */
    public function getPromotionalProducts(): Collection
    {
        if (empty($this->product_ids) || ! is_array($this->product_ids)) {
            return new Collection;
        }

        return Product::whereIn('id', $this->product_ids)->get();
    }

    /**
     * Get the Quill description converted to inline styles for email.
     */
    public function getFormattedDescriptionAttribute(): string
    {
        return static::inlineQuillEmailStyles($this->description);
    }

    /**
     * Convert Quill rich text editor HTML to inline CSS styles for HTML email client compatibility.
     */
    public static function inlineQuillEmailStyles(?string $html): string
    {
        if (empty($html)) {
            return '';
        }

        $addStyleToTag = function (string $tagHtml, string $styleToAdd): string {
            if (preg_match('/style=["\']([^"\']*)["\']/i', $tagHtml, $sm)) {
                $existing = rtrim(trim($sm[1]), ';');

                return preg_replace('/style=["\'][^"\']*["\']/i', 'style="'.$existing.'; '.$styleToAdd.'"', $tagHtml);
            }

            return preg_replace('/(\/?>)$/', ' style="'.$styleToAdd.'"$1', $tagHtml);
        };

        // Alignments
        $html = preg_replace_callback('/<([a-z0-9]+)[^>]*class=["\'][^"\']*ql-align-center[^"\']*["\'][^>]*>/i', function ($m) use ($addStyleToTag) {
            return $addStyleToTag($m[0], 'text-align: center;');
        }, $html);

        $html = preg_replace_callback('/<([a-z0-9]+)[^>]*class=["\'][^"\']*ql-align-right[^"\']*["\'][^>]*>/i', function ($m) use ($addStyleToTag) {
            return $addStyleToTag($m[0], 'text-align: right;');
        }, $html);

        $html = preg_replace_callback('/<([a-z0-9]+)[^>]*class=["\'][^"\']*ql-align-justify[^"\']*["\'][^>]*>/i', function ($m) use ($addStyleToTag) {
            return $addStyleToTag($m[0], 'text-align: justify;');
        }, $html);

        // Sizes
        $html = preg_replace_callback('/<([a-z0-9]+)[^>]*class=["\'][^"\']*ql-size-small[^"\']*["\'][^>]*>/i', function ($m) use ($addStyleToTag) {
            return $addStyleToTag($m[0], 'font-size: 11px;');
        }, $html);

        $html = preg_replace_callback('/<([a-z0-9]+)[^>]*class=["\'][^"\']*ql-size-large[^"\']*["\'][^>]*>/i', function ($m) use ($addStyleToTag) {
            return $addStyleToTag($m[0], 'font-size: 18px;');
        }, $html);

        $html = preg_replace_callback('/<([a-z0-9]+)[^>]*class=["\'][^"\']*ql-size-huge[^"\']*["\'][^>]*>/i', function ($m) use ($addStyleToTag) {
            return $addStyleToTag($m[0], 'font-size: 24px;');
        }, $html);

        // Headings
        $html = preg_replace_callback('/<h1[^>]*>/i', function ($m) use ($addStyleToTag) {
            return $addStyleToTag($m[0], 'font-size: 24px; font-weight: 800; color: #0f172a; margin: 16px 0 8px 0; line-height: 1.35;');
        }, $html);

        $html = preg_replace_callback('/<h2[^>]*>/i', function ($m) use ($addStyleToTag) {
            return $addStyleToTag($m[0], 'font-size: 20px; font-weight: 700; color: #0f172a; margin: 14px 0 6px 0; line-height: 1.35;');
        }, $html);

        $html = preg_replace_callback('/<h3[^>]*>/i', function ($m) use ($addStyleToTag) {
            return $addStyleToTag($m[0], 'font-size: 16px; font-weight: 700; color: #0f172a; margin: 12px 0 6px 0; line-height: 1.4;');
        }, $html);

        // Paragraphs
        $html = preg_replace_callback('/<p[^>]*>/i', function ($m) use ($addStyleToTag) {
            return $addStyleToTag($m[0], 'margin: 0 0 12px 0; line-height: 1.7;');
        }, $html);

        // Blockquotes
        $html = preg_replace_callback('/<blockquote[^>]*>/i', function ($m) use ($addStyleToTag) {
            return $addStyleToTag($m[0], 'margin: 12px 0; padding: 10px 16px; border-left: 4px solid #2563eb; background-color: #f8fafc; color: #475569; font-style: italic;');
        }, $html);

        return $html;
    }
}
