<?php

namespace App\Http\Controllers\Association;

use App\Http\Requests\Association\StoreAnnouncementRequest;
use App\Models\Association;
use App\Notifications\AssociationAnnouncement;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class AnnouncementController
{
    public function index(Request $request)
    {
        $group = Association::findOrFail($request->user()->officerAssociationId());
        Gate::authorize('manage', $group);

        return view('association.announcements.index', compact('group'));
    }

    public function store(StoreAnnouncementRequest $request, AuditLogService $audit)
    {
        $group = Association::findOrFail($request->user()->officerAssociationId());
        Gate::authorize('premium', $group);
        DB::transaction(function () use ($request, $group, $audit) {
            $id = (string) Str::uuid();
            $group->members()->where('status', 'active')->where('position', 'member')->with('user')->eachById(fn ($member) => $member->user->notify(new AssociationAnnouncement($request->validated('message'), $id)));
            $audit->record('AnnouncementSent', $group->id, $request->user()->id, ['announcement_id' => $id]);
        });

        return back()->with('status', __('common.sent'));
    }
}
