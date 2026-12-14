<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PageController extends Controller
{
    /**
     * Display a listing of custom pages.
     */
    public function index(Request $request): View
    {
        $query = Page::query();

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $pages = $query->latest('id')->paginate(15)->withQueryString();

        $stats = [
            'total' => Page::count(),
            'active' => Page::where('status', 'active')->count(),
            'inactive' => Page::where('status', 'inactive')->count(),
        ];

        return view('admin.pages.index', compact('pages', 'stats'));
    }

    /**
     * Show the form for creating a new custom page.
     */
    public function create(): View
    {
        return view('admin.pages.create');
    }

    /**
     * Store a newly created custom page in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:pages,slug'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'details' => ['nullable', 'string'],
        ]);

        if (empty($validated['slug'])) {
            $validated['slug'] = Page::generateUniqueSlug($validated['title']);
        } else {
            $validated['slug'] = Str::slug($validated['slug']);
        }

        $page = Page::create($validated);

        return redirect()->route('admin.pages.index')
            ->with('success', "Page '{$page->title}' created successfully.");
    }

    /**
     * Show the form for editing the specified custom page.
     */
    public function edit(Page $page): View
    {
        return view('admin.pages.edit', compact('page'));
    }

    /**
     * Update the specified custom page in storage.
     */
    public function update(Request $request, Page $page): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('pages', 'slug')->ignore($page->id)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'details' => ['nullable', 'string'],
        ]);

        if (empty($validated['slug'])) {
            $validated['slug'] = Page::generateUniqueSlug($validated['title'], $page->id);
        } else {
            $validated['slug'] = Str::slug($validated['slug']);
        }

        $page->update($validated);

        return redirect()->route('admin.pages.index')
            ->with('success', "Page '{$page->title}' updated successfully.");
    }

    /**
     * Remove the specified custom page from storage.
     */
    public function destroy(Page $page): RedirectResponse
    {
        $title = $page->title;
        $page->delete();

        return redirect()->route('admin.pages.index')
            ->with('success', "Page '{$title}' deleted successfully.");
    }

    /**
     * Toggle the active/inactive status of a page.
     */
    public function toggleStatus(Page $page, Request $request): RedirectResponse|JsonResponse
    {
        $page->status = $page->status === 'active' ? 'inactive' : 'active';
        $page->save();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'status' => $page->status,
                'message' => "Page status changed to {$page->status}.",
            ]);
        }

        return back()->with('success', "Page '{$page->title}' is now {$page->status}.");
    }
}
