<?php

namespace App\Jobs;

use App\Models\SmsCampaign;
use App\Models\SmsLog;
use App\Services\SmsGatewayService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessPromotionalSmsCampaign implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Timeout for long campaign (1 hour).
     */
    public int $timeout = 3600;

    /**
     * Create a new job instance.
     *
     * @param  list<string>  $phoneNumbers
     */
    public function __construct(
        public SmsCampaign $campaign,
        public array $phoneNumbers,
        public string $message
    ) {}

    /**
     * Execute the job.
     */
    public function handle(SmsGatewayService $smsService): void
    {
        $this->campaign->update([
            'status' => 'processing',
        ]);

        $sentCount = 0;
        $failedCount = 0;
        $total = count($this->phoneNumbers);

        foreach ($this->phoneNumbers as $index => $phone) {
            $formattedPhone = $smsService->formatPhoneNumber($phone);

            // Create initial log
            $log = SmsLog::create([
                'sms_campaign_id' => $this->campaign->id,
                'phone_number' => $formattedPhone,
                'message' => $this->message,
                'status' => 'pending',
            ]);

            // Dispatch SMS through Gateway
            $result = $smsService->sendSingleSms($formattedPhone, $this->message);

            if ($result['success']) {
                $sentCount++;
                $log->update([
                    'status' => 'sent',
                    'csms_id' => $result['csms_id'],
                    'reference_id' => $result['reference_id'],
                    'response_details' => $result['response'],
                    'sent_at' => now(),
                ]);
            } else {
                $failedCount++;
                $log->update([
                    'status' => 'failed',
                    'csms_id' => $result['csms_id'],
                    'response_details' => [
                        'error_message' => $result['message'],
                        'status_code' => $result['status_code'],
                        'raw' => $result['response'],
                    ],
                ]);
            }

            // Update counts incrementally
            $this->campaign->update([
                'sent_count' => $sentCount,
                'failed_count' => $failedCount,
            ]);

            // Random delay between 10 to 15 seconds except for the last recipient
            if ($index < $total - 1) {
                $delaySeconds = rand(10, 15);
                sleep($delaySeconds);
            }
        }

        $this->campaign->update([
            'status' => $failedCount === $total && $total > 0 ? 'failed' : 'completed',
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
        ]);
    }
}
