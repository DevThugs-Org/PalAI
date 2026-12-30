<?php

namespace App\Services;

use App\Domain\Oversight\Contracts\AuditableEvent;
use App\Models\AuditLog;

class AuditLogService
{
    public function handle(AuditableEvent $event): void
    {
        $this->record(class_basename($event), $event->subjectId, $event->actorId, array_filter(['state' => $event->state ?? $event->decision ?? null]));
    }

    public function record(string $action, int $subject, ?int $actor, array $context = []): void
    {
        $type = match ($action) {
            'UserSignedIn','RoleChanged' => 'User','MembershipStatusChanged','RecordSharingGranted','RecordSharingWithdrawn' => 'AssociationMember','FarmReviewed' => 'Farm','AssessmentCompleted' => 'DiseaseAssessment','ApplicationReviewed' => 'AssistanceApplication','LossReportReviewed' => 'IncomeLossReport','SubscriptionStatusChanged','SubscriptionRequested' => 'Subscription','AnnouncementSent' => 'Association',default => 'Report'
        };
        AuditLog::create(['action' => $action, 'subject_type' => $type, 'subject_id' => $subject, 'actor_id' => $actor, 'context' => $context]);
    }
}
