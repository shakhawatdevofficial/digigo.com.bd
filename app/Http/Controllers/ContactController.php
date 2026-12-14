<?php

namespace App\Http\Controllers;

use App\Models\AdminNotification;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ContactController extends Controller
{
    /**
     * Display the contact us page.
     */
    public function index(): View
    {
        return view('contact');
    }

    /**
     * Store a newly submitted contact message via AJAX.
     */
    public function send(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $contact = ContactMessage::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'status' => 'unread',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        // Trigger Admin Notification
        AdminNotification::create([
            'type' => 'contact',
            'title' => 'New Contact Message',
            'message' => "New message from {$contact->name} regarding \"{$contact->subject}\"",
            'link' => route('admin.contacts.show', $contact->id),
            'data' => [
                'contact_id' => $contact->id,
                'name' => $contact->name,
                'email' => $contact->email,
                'phone' => $contact->phone,
                'subject' => $contact->subject,
            ],
            'is_read' => false,
        ]);

        Cache::forget('admin_sidebar_counts');

        return response()->json([
            'success' => true,
            'message' => 'Thank you! Your message has been sent successfully. We will get back to you shortly.',
            'contact' => [
                'id' => $contact->id,
                'name' => $contact->name,
            ],
        ]);
    }
}
