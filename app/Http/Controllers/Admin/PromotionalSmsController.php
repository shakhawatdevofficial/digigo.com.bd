<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessPromotionalSmsCampaign;
use App\Models\Setting;
use App\Models\SmsCampaign;
use App\Models\SmsLog;
use App\Models\User;
use App\Services\SmsGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PromotionalSmsController extends Controller
{
    public function __construct(
        protected SmsGatewayService $smsService
    ) {}

    /**
     * Display SMS Promotion page.
     */
    public function index(): View
    {
        $campaigns = SmsCampaign::latest()->paginate(10);
        $recentLogs = SmsLog::with('campaign')->latest()->limit(15)->get();

        // Customer count estimation (exclude admin accounts)
        $userPhonesCount = User::where('role', '!=', 'admin')->whereNotNull('phone')->where('phone', '!=', '')->distinct('phone')->count('phone');
        $orderPhonesCount = 0;

        // Check Gateway balance
        $balanceInfo = $this->smsService->getBalance();

        $savedApiToken = Setting::get('sms_api_token', config('sms.api_token', ''));
        $savedSid = Setting::get('sms_sid', config('sms.sid', ''));
        $savedBaseUrl = Setting::get('sms_base_url', config('sms.base_url', 'https://mobilesms.store'));

        return view('admin.sms.index', compact(
            'campaigns',
            'recentLogs',
            'userPhonesCount',
            'orderPhonesCount',
            'balanceInfo',
            'savedApiToken',
            'savedSid',
            'savedBaseUrl'
        ));
    }

    /**
     * Fetch recipient preview numbers via AJAX based on selected option.
     */
    public function fetchRecipientsPreview(Request $request): JsonResponse
    {
        $type = $request->input('recipient_type', 'all_customers');
        $phoneNumbers = [];

        if ($type === 'all_customers') {
            $userPhones = User::where('role', '!=', 'admin')
                ->whereNotNull('phone')
                ->where('phone', '!=', '')
                ->pluck('phone')
                ->toArray();

            $cleanNumbers = [];

            foreach ($userPhones as $num) {
                $cleaned = $this->smsService->formatPhoneNumber((string) $num);
                if ($this->smsService->isValidBangladeshiNumber($cleaned)) {
                    $cleanNumbers[$cleaned] = true;
                }
            }

            $phoneNumbers = array_keys($cleanNumbers);
        }

        return response()->json([
            'count' => count($phoneNumbers),
            'numbers' => array_slice($phoneNumbers, 0, 100), // Preview top 100
            'total_preview' => count($phoneNumbers),
        ]);
    }

    /**
     * Parse and preview uploaded Excel / CSV file.
     */
    public function parseCsv(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx,xls|max:5120',
        ]);

        $file = $request->file('file');
        $path = $file->getRealPath();

        $phoneNumbers = [];
        $invalidNumbers = [];

        if (($handle = fopen($path, 'r')) !== false) {
            $rowNumber = 0;
            while (($row = fgetcsv($handle, 1000, ',')) !== false) {
                $rowNumber++;
                if (empty($row)) {
                    continue;
                }

                // Check cells in row for phone number
                foreach ($row as $cell) {
                    $cell = trim($cell);
                    if ($cell === '' || strtolower($cell) === 'phone' || strtolower($cell) === 'number' || strtolower($cell) === 'mobile') {
                        continue;
                    }

                    $formatted = $this->smsService->formatPhoneNumber($cell);
                    if ($this->smsService->isValidBangladeshiNumber($formatted)) {
                        $phoneNumbers[$formatted] = true;
                    } elseif (preg_match('/[0-9]{5,}/', $cell)) {
                        $invalidNumbers[] = $cell;
                    }
                }
            }
            fclose($handle);
        }

        $validList = array_keys($phoneNumbers);

        return response()->json([
            'success' => true,
            'count' => count($validList),
            'numbers' => array_slice($validList, 0, 100),
            'all_numbers' => $validList,
            'invalid_count' => count($invalidNumbers),
            'invalid_samples' => array_slice($invalidNumbers, 0, 5),
        ]);
    }

    /**
     * Download sample CSV template.
     */
    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="sms_recipient_template.csv"',
        ];

        return response()->stream(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Phone Number', 'Customer Name', 'Notes']);
            fputcsv($handle, ['01700000000', 'Rahim Uddin', 'VIP Customer']);
            fputcsv($handle, ['01800000000', 'Karim Mia', 'Regular Buyer']);
            fputcsv($handle, ['01900000000', 'Sultana Begum', 'Dhaka']);
            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Store and queue SMS Campaign.
     */
    public function send(Request $request): RedirectResponse
    {
        $request->validate([
            'title' => 'nullable|string|max:150',
            'recipient_type' => 'required|in:all_customers,custom,excel_csv',
            'message' => 'required|string|max:1000',
            'custom_numbers' => 'nullable|string',
            'uploaded_numbers_json' => 'nullable|string',
        ]);

        $recipientType = $request->input('recipient_type');
        $rawMessage = trim($request->input('message'));
        $title = $request->input('title') ?: ('Campaign '.now()->format('d M, Y h:i A'));

        $phoneNumbers = [];

        if ($recipientType === 'all_customers') {
            $userPhones = User::where('role', '!=', 'admin')->whereNotNull('phone')->where('phone', '!=', '')->pluck('phone')->toArray();

            $unique = [];
            foreach ($userPhones as $num) {
                $cleaned = $this->smsService->formatPhoneNumber((string) $num);
                if ($this->smsService->isValidBangladeshiNumber($cleaned)) {
                    $unique[$cleaned] = true;
                }
            }
            $phoneNumbers = array_keys($unique);
        } elseif ($recipientType === 'custom') {
            $customText = (string) $request->input('custom_numbers', '');
            $exploded = preg_split('/[\r\n,]+/', $customText);
            $unique = [];
            foreach ($exploded as $num) {
                $trimmed = trim($num);
                if ($trimmed === '') {
                    continue;
                }
                $cleaned = $this->smsService->formatPhoneNumber($trimmed);
                if ($this->smsService->isValidBangladeshiNumber($cleaned)) {
                    $unique[$cleaned] = true;
                }
            }
            $phoneNumbers = array_keys($unique);
        } elseif ($recipientType === 'excel_csv') {
            $json = $request->input('uploaded_numbers_json');
            if ($json) {
                $decoded = json_decode($json, true);
                if (is_array($decoded)) {
                    $unique = [];
                    foreach ($decoded as $num) {
                        $cleaned = $this->smsService->formatPhoneNumber((string) $num);
                        if ($this->smsService->isValidBangladeshiNumber($cleaned)) {
                            $unique[$cleaned] = true;
                        }
                    }
                    $phoneNumbers = array_keys($unique);
                }
            }
        }

        if (empty($phoneNumbers)) {
            return back()->with('error', 'কোনো সঠিক প্রাপক ফোন নম্বর পাওয়া যায়নি। অনুগ্রহ করে সঠিক নম্বর প্রদান করুন।');
        }

        // Create Campaign Record
        $campaign = SmsCampaign::create([
            'title' => $title,
            'recipient_type' => $recipientType,
            'message' => $rawMessage,
            'total_recipients' => count($phoneNumbers),
            'sent_count' => 0,
            'failed_count' => 0,
            'status' => 'pending',
        ]);

        // Dispatch Queue Job
        ProcessPromotionalSmsCampaign::dispatch($campaign, $phoneNumbers, $rawMessage);

        return back()->with('success', "SMS Campaign '{$title}' সফলভাবে Queue-তে যুক্ত হয়েছে! মোট প্রাপক: ".count($phoneNumbers).' জন। প্রতি ১০-১৫ সেকেন্ড বিরতিতে SMS পাঠানো হচ্ছে।');
    }

    /**
     * Update SMS Gateway Settings.
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $request->validate([
            'sms_base_url' => 'required|url',
            'sms_api_token' => 'required|string',
            'sms_sid' => 'required|string',
        ]);

        Setting::updateOrCreate(
            ['key' => 'sms_base_url'],
            ['value' => $request->sms_base_url, 'group' => 'sms', 'type' => 'string']
        );

        Setting::updateOrCreate(
            ['key' => 'sms_api_token'],
            ['value' => $request->sms_api_token, 'group' => 'sms', 'type' => 'string']
        );

        Setting::updateOrCreate(
            ['key' => 'sms_sid'],
            ['value' => $request->sms_sid, 'group' => 'sms', 'type' => 'string']
        );

        // Clear settings cache
        Cache::forget(Setting::CACHE_KEY);

        return back()->with('success', 'SMS Gateway সেটিংস সফলভাবে সংরক্ষিত হয়েছে!');
    }
}
