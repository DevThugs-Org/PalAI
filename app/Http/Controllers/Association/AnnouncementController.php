<?php

namespace App\Http\Controllers\Association;

use App\Http\Requests\Association\PortalFilterRequest;
use App\Http\Requests\Association\StoreAnnouncementRequest;
use App\Models\AssistanceProgram;
use App\Models\Association;
use App\Models\AuditLog;
use App\Notifications\AssociationAnnouncement;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class AnnouncementController
{
    public function index(PortalFilterRequest $request)
    {
        $group = Association::findOrFail($request->user()->officerAssociationId());
        Gate::authorize('manage', $group);

        $history = AuditLog::where('subject_type', 'Association')->where('subject_id', $group->id)->where('action', 'AnnouncementSent')->latest('id')->limit(10)->get();
        // Audit rows are already limited to this association, so only its own messages can match.
        $sent = DB::table('notifications')->where('type', AssociationAnnouncement::class)
            ->whereIn('data->announcement_id', $history->pluck('context.announcement_id')->filter()->all())->get(['data', 'read_at'])
            ->map(fn ($row) => json_decode($row->data, true) + ['read' => $row->read_at !== null])->groupBy('announcement_id')
            ->map(fn ($rows) => ['message' => $rows[0]['message'], 'recipients' => $rows->count(), 'read' => $rows->where('read', true)->count()]);
        $program = $request->filled('program') ? AssistanceProgram::find($request->integer('program')) : null;

        return view('association.announcements.index', compact('group', 'history', 'sent') + [
            'draft' => $program ? __('portal.program_message', ['name' => $program->name, 'eligibility' => $program->eligibility, 'opens' => $program->opens_on->translatedFormat('M d, Y'), 'closes' => $program->closes_on->translatedFormat('M d, Y')]) : '',
            'members' => $group->members()->where('position', 'member')->count(),
            'recipients' => $group->members()->where('status', 'active')->where('position', 'member')->count(),
        ]);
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
