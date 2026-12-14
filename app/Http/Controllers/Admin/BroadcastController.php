<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendBroadcastCampaignJob;
use App\Models\BroadcastCampaign;
use App\Models\Product;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BroadcastController extends Controller
{
    /**
     * Display a listing of broadcast campaigns.
     */
    public function index(): View
    {
        $campaigns = BroadcastCampaign::with('author')->latest()->paginate(15);

        $stats = [
            'total_campaigns' => BroadcastCampaign::count(),
            'active_subscribers' => Subscriber::where('status', 'active')->count(),
            'registered_users' => User::where('role', '!=', 'admin')->count(),
            'total_sent' => BroadcastCampaign::sum('sent_count'),
        ];

        return view('admin.broadcasts.index', compact('campaigns', 'stats'));
    }

    /**
     * Show the form for creating a new promotional broadcast.
     */
    public function create(): View
    {
        $activeSubscribersCount = Subscriber::where('status', 'active')->count();
        $registeredUsersCount = User::where('role', '!=', 'admin')->count();

        $products = Product::select('id', 'name', 'price', 'sale_price', 'product_type', 'thumbnail')
            ->latest()
            ->get();

        return view('admin.broadcasts.create', compact('activeSubscribersCount', 'registeredUsersCount', 'products'));
    }

    /**
     * Render live HTML preview for email/notification template.
     */
    public function preview(Request $request): JsonResponse
    {
        $campaign = new BroadcastCampaign([
            'title' => $request->input('title') ?: 'Exclusive Promotional Deals',
            'short_description' => $request->input('short_description') ?: 'Special offers curated for our valued customers.',
            'description' => $request->input('description') ?? '',
            'product_ids' => $request->input('product_ids', []),
            'channel' => $request->input('channel', 'both'),
            'action_url' => $request->input('action_url'),
        ]);

        $productIds = $request->input('product_ids', []);
        $products = ! empty($productIds)
            ? Product::whereIn('id', (array) $productIds)->get()
            : collect();

        $unsubscribeUrl = url('/newsletter/unsubscribe/preview-sample');

        $emailHtml = view('emails.broadcast_promotional', compact('campaign', 'products', 'unsubscribeUrl'))->render();

        return response()->json([
            'success' => true,
            'email_html' => $emailHtml,
            'title' => $campaign->title,
            'short_description' => $campaign->short_description,
            'channel' => $campaign->channel,
        ]);
    }

    /**
     * Store and queue a newly created broadcast.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'channel' => ['required', 'in:email,notification,both'],
            'target_audience' => ['required', 'in:subscribers,users,all'],
            'title' => ['required', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'action_url' => ['nullable', 'string', 'max:1000'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'email_delay' => ['required', 'string'],
            'custom_delay_seconds' => ['nullable', 'integer', 'min:1', 'max:600'],
        ]);

        $emailDelay = $validated['email_delay'];
        if ($emailDelay === 'custom' && ! empty($validated['custom_delay_seconds'])) {
            $emailDelay = (string) $validated['custom_delay_seconds'];
        }

        $campaign = BroadcastCampaign::create([
            'user_id' => auth()->id(),
            'channel' => $validated['channel'],
            'target_audience' => $validated['target_audience'],
            'title' => $validated['title'],
            'short_description' => $validated['short_description'] ?? null,
            'description' => $validated['description'] ?? null,
            'action_url' => $validated['action_url'] ?? null,
            'product_ids' => $validated['product_ids'] ?? [],
            'email_delay' => $emailDelay,
            'status' => 'queued',
        ]);

        // Dispatch background queue job
        SendBroadcastCampaignJob::dispatch($campaign);

        return redirect()->route('admin.broadcasts.index')
            ->with('success', 'Broadcast campaign has been queued successfully! It is processing in the background.');
    }

    /**
     * Display a specific past broadcast campaign.
     */
    public function show(BroadcastCampaign $broadcast): View
    {
        $broadcast->load('author');
        $products = $broadcast->getPromotionalProducts();
        $unsubscribeUrl = url('/newsletter/unsubscribe/sample');

        return view('admin.broadcasts.show', compact('broadcast', 'products', 'unsubscribeUrl'));
    }

    /**
     * Remove the specified campaign from storage.
     */
    public function destroy(BroadcastCampaign $broadcast): RedirectResponse
    {
        $broadcast->delete();

        return redirect()->route('admin.broadcasts.index')
            ->with('success', 'Broadcast campaign log deleted successfully.');
    }
}
