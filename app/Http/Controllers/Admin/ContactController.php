<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ContactController extends Controller
{
    /**
     * Display a listing of contact messages with search and status filtering.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');

        $query = ContactMessage::query()->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%");
            });
        }

        if ($status && in_array($status, ['unread', 'read'], true)) {
            $query->where('status', $status);
        }

        $messages = $query->paginate(15)->withQueryString();

        $totalCount = ContactMessage::count();
        $unreadCount = ContactMessage::where('status', 'unread')->count();
        $readCount = ContactMessage::where('status', 'read')->count();

        return view('admin.contacts.index', compact(
            'messages',
            'search',
            'status',
            'totalCount',
            'unreadCount',
            'readCount'
        ));
    }

    /**
     * Display the specified contact message details.
     */
    public function show(ContactMessage $contact): View
    {
        if ($contact->isUnread()) {
            $contact->markAsRead();
            Cache::forget('admin_sidebar_counts');
        }

        return view('admin.contacts.show', compact('contact'));
    }

    /**
     * Toggle read/unread status for a contact message.
     */
    public function toggleStatus(ContactMessage $contact): RedirectResponse
    {
        if ($contact->isUnread()) {
            $contact->markAsRead();
            $msg = 'Message marked as read.';
        } else {
            $contact->markAsUnread();
            $msg = 'Message marked as unread.';
        }

        Cache::forget('admin_sidebar_counts');

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Delete the specified contact message.
     */
    public function destroy(ContactMessage $contact): RedirectResponse
    {
        $contact->delete();
        Cache::forget('admin_sidebar_counts');

        return redirect()->route('admin.contacts.index')->with('success', 'Contact message deleted successfully.');
    }

    /**
     * Handle bulk actions for contact messages (mark read / unread / delete).
     */
    public function bulkAction(Request $request): RedirectResponse
    {
        $action = $request->input('action');
        $ids = (array) $request->input('selected_ids', []);

        if (empty($ids)) {
            return redirect()->back()->with('error', 'Please select at least one message.');
        }

        if ($action === 'mark_read') {
            ContactMessage::whereIn('id', $ids)->update(['status' => 'read']);
            $msg = count($ids).' messages marked as read.';
        } elseif ($action === 'mark_unread') {
            ContactMessage::whereIn('id', $ids)->update(['status' => 'unread']);
            $msg = count($ids).' messages marked as unread.';
        } elseif ($action === 'delete') {
            ContactMessage::whereIn('id', $ids)->delete();
            $msg = count($ids).' messages deleted.';
        } else {
            return redirect()->back()->with('error', 'Invalid action selected.');
        }

        Cache::forget('admin_sidebar_counts');

        return redirect()->back()->with('success', $msg);
    }
}
