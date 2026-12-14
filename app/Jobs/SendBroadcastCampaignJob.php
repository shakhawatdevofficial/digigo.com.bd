<?php

namespace App\Jobs;

use App\Mail\BroadcastPromotionalMail;
use App\Models\BroadcastCampaign;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SendBroadcastCampaignJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public BroadcastCampaign $campaign
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $this->campaign->update(['status' => 'processing']);

        $products = $this->campaign->getPromotionalProducts();
        $totalSent = 0;

        try {
            // 1. Process In-App User Notifications (No time delay as requested)
            if (in_array($this->campaign->channel, ['notification', 'both'], true)) {
                $targetUsers = User::where('role', '!=', 'admin')->get();

                $promoLink = url('/');
                if (! empty($this->campaign->action_url)) {
                    $promoLink = str_starts_with($this->campaign->action_url, 'http')
                        ? $this->campaign->action_url
                        : url($this->campaign->action_url);
                } elseif ($products->isNotEmpty()) {
                    $promoLink = route('product.show', $products->first()->slug);
                }

                foreach ($targetUsers as $user) {
                    UserNotification::create([
                        'user_id' => $user->id,
                        'type' => 'broadcast',
                        'title' => $this->campaign->title,
                        'message' => $this->campaign->short_description ?: Str::limit(strip_tags($this->campaign->description), 150),
                        'link' => $promoLink,
                        'data' => [
                            'campaign_id' => $this->campaign->id,
                            'has_products' => $products->isNotEmpty(),
                        ],
                        'is_read' => false,
                    ]);
                    $totalSent++;
                }
            }

            // 2. Process Email Broadcast with Staggered Delay
            if (in_array($this->campaign->channel, ['email', 'both'], true)) {
                $emails = collect();

                if ($this->campaign->target_audience === 'subscribers') {
                    $emails = Subscriber::where('status', 'active')->pluck('email');
                } elseif ($this->campaign->target_audience === 'users') {
                    $emails = User::where('role', '!=', 'admin')->pluck('email');
                } else {
                    // 'all'
                    $subEmails = Subscriber::where('status', 'active')->pluck('email');
                    $userEmails = User::where('role', '!=', 'admin')->pluck('email');
                    $emails = $subEmails->merge($userEmails);
                }

                $emails = $emails->filter()->unique()->values();

                $cumulativeDelaySeconds = 0;

                foreach ($emails as $index => $email) {
                    // Calculate step delay based on admin configuration
                    $emailDelaySetting = (string) $this->campaign->email_delay;

                    if (is_numeric($emailDelaySetting)) {
                        $stepDelay = max(0, (int) $emailDelaySetting);
                    } elseif ($emailDelaySetting === 'none') {
                        $stepDelay = 0;
                    } elseif ($emailDelaySetting === 'random_1_5') {
                        $stepDelay = rand(1, 5);
                    } elseif ($emailDelaySetting === 'random_5_10') {
                        $stepDelay = rand(5, 10);
                    } elseif (str_starts_with($emailDelaySetting, 'random_')) {
                        $parts = explode('_', $emailDelaySetting);
                        $min = isset($parts[1]) ? (int) $parts[1] : 1;
                        $max = isset($parts[2]) ? (int) $parts[2] : 5;
                        $stepDelay = rand(min($min, $max), max($min, $max));
                    } else {
                        $stepDelay = rand(1, 5);
                    }

                    // For the first recipient, send immediately (delay 0), then stagger subsequent emails
                    if ($index > 0) {
                        $cumulativeDelaySeconds += $stepDelay;
                    }

                    if ($cumulativeDelaySeconds > 0) {
                        Mail::to($email)->later(
                            now()->addSeconds($cumulativeDelaySeconds),
                            new BroadcastPromotionalMail($this->campaign, $products, $email)
                        );
                    } else {
                        Mail::to($email)->queue(
                            new BroadcastPromotionalMail($this->campaign, $products, $email)
                        );
                    }

                    $totalSent++;
                }
            }

            $this->campaign->update([
                'recipients_count' => $totalSent,
                'sent_count' => $totalSent,
                'status' => 'completed',
            ]);
        } catch (\Throwable $e) {
            Log::error('Broadcast Campaign Failed: '.$e->getMessage(), [
                'campaign_id' => $this->campaign->id,
                'trace' => $e->getTraceAsString(),
            ]);

            $this->campaign->update(['status' => 'failed']);
            throw $e;
        }
    }
}
