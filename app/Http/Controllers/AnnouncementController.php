<?php

// app/Http/Controllers/AnnouncementController.php
namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $showArchived = $request->boolean('archived');

        $announcements = Announcement::query()
            ->when($showArchived, fn($q) => $q->archived(),
                              fn($q) => $q->notArchived())
            ->orderByDesc('date')
            ->paginate(12)
            ->withQueryString();

        return view('admin.announcement', compact('announcements'));
    }

    public function clientIndex()
    {
        $announcements = Announcement::notArchived()
            ->orderByDesc('date')
            ->paginate(12);
        return view('client.announcement', compact('announcements'));
    }

    // ...create, store, edit, update unchanged...

    public function destroy(Announcement $announcement)
    {
        $announcement->archive();
        return redirect()->route('announcements.index')->with('success', 'Announcement archived.');
    }

    public function restore(string $id)
    {
        $announcement = Announcement::where('id', $id)->firstOrFail();
        $announcement->restore();

        return redirect()->route('announcements.index')
            ->with('success', 'Announcement restored.');
    }

    public function forceDelete(string $id)
    {
        $announcement = Announcement::where('id', $id)->firstOrFail();

        if ($announcement->image_path && Storage::disk('public')->exists($announcement->image_path)) {
            Storage::disk('public')->delete($announcement->image_path);
        }
        $announcement->delete();

        return redirect()->route('announcements.index')
            ->with('success', 'Announcement permanently deleted.');
    }

    public function show(Announcement $announcement)
    {
        return view('announcements.show', compact('announcement'));
    }
}

