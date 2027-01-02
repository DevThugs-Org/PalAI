<?php

namespace App\Services;

use App\Domain\Oversight\Contracts\AuditableEvent;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditLogService
{
    public function persist(Model $item, string $type, array $fields): bool
    {
        $changed = array_values(array_intersect($fields, array_keys($item->getDirty())));
        if (! $changed) {
            return false;
        }
        $action = $type.($item->exists ? 'Updated' : 'Created');
        $item->save();
        $this->record($action, $item->id, auth()->id(), ['fields' => $changed]);

        return true;
    }

    public function handle(AuditableEvent $event): void
    {
        $this->record(class_basename($event), $event->subjectId, $event->actorId, array_filter(['state' => $event->state ?? $event->decision ?? null]));
    }

    public function record(string $action, int $subject, ?int $actor, array $context = []): void
    {
        $type = match ($action) {
            'ProgramCreated','ProgramUpdated' => 'AssistanceProgram',
            'MaterialCreated','MaterialUpdated','MaterialStatusChanged' => 'InfoMaterial',
            'AssociationCreated','AssociationUpdated' => 'Association',
            'EvidenceDownloaded' => 'IncomeLossReport',
            'FarmerUpdated','UserSignedIn','RoleChanged' => 'User','MembershipStatusChanged' => 'AssociationMember','FarmReviewed' => 'Farm','AssessmentCompleted' => 'DiseaseAssessment','ApplicationReviewed' => 'AssistanceApplication','LossReportReviewed' => 'IncomeLossReport','SubscriptionStatusChanged','SubscriptionRequested' => 'Subscription','AnnouncementSent' => 'Association',default => 'Report'
        };
        AuditLog::create(['action' => $action, 'subject_type' => $type, 'subject_id' => $subject, 'actor_id' => $actor, 'context' => $context]);
    }
}
