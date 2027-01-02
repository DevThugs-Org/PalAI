<?php

namespace App\Services;

use App\Models\AssistanceApplication;
use App\Models\AssistanceProgram;
use App\Models\Association;
use App\Models\AssociationMember;
use App\Models\AuditLog;
use App\Models\Farm;
use App\Models\IncomeLossReport;
use App\Models\InfoMaterial;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Lang;

/** Turns stored audit entries into readable text. Only known context fields are shown. */
class AuditPresenter
{
    private const STATES = [
        'AssociationMember' => 'common.status.',
        'Subscription' => 'common.status.',
        'Farm' => 'farming.',
        'AssistanceApplication' => 'assistance.',
        'IncomeLossReport' => 'assistance.',
        'User' => 'audit.roles.',
    ];

    public static function actions(): array
    {
        return __('audit.actions');
    }

    public function rows(iterable $items): array
    {
        $items = collect($items);
        $links = $this->links($items);

        return $items->map(fn (AuditLog $item) => [
            'at' => $item->created_at,
            'actor' => $this->actor($item),
            'action' => $this->label('audit.actions.', $item->action, 'audit.other_action'),
            'record' => $this->label('audit.records.', $item->subject_type, 'audit.other_record').' #'.$item->subject_id,
            'url' => $links[$item->subject_type][$item->subject_id] ?? null,
            'details' => $this->details($item),
        ])->all();
    }

    private function label(string $prefix, mixed $key, string $fallback): string
    {
        return is_string($key) && preg_match('/^[A-Za-z_]+$/D', $key) && Lang::has($prefix.$key) ? __($prefix.$key) : __($fallback);
    }

    private function actor(AuditLog $item): string
    {
        if ($item->actor_id === null) {
            return __('audit.system');
        }

        return $item->actor?->name ?? __('audit.missing_user', ['id' => $item->actor_id]);
    }

    private function details(AuditLog $item): array
    {
        $context = is_array($item->context) ? $item->context : [];
        $details = [];
        $unknown = false;
        foreach ($context as $key => $value) {
            $text = match ($key) {
                'fields' => $this->fields($value),
                'state' => $this->state($item->subject_type, $value),
                'type' => $this->known('admin.types.', $value, 'audit.report'),
                'area' => $this->known('audit.roles.', $value, 'audit.area'),
                'filters' => $this->filters($value),
                default => null,
            };
            $text === null ? $unknown = true : $details[] = $text;
        }
        if ($unknown) {
            $details[] = __('audit.more');
        }

        return array_values(array_filter($details, 'filled'));
    }

    private function known(string $prefix, mixed $value, string $sentence): ?string
    {
        return is_string($value) && preg_match('/^[a-z_]+$/D', $value) && Lang::has($prefix.$value)
            ? __($sentence, ['value' => __($prefix.$value)]) : null;
    }

    private function fields(mixed $fields): ?string
    {
        if (! is_array($fields)) {
            return null;
        }
        $names = [];
        foreach ($fields as $field) {
            if (! is_string($field) || ! preg_match('/^[a-z_]+$/D', $field) || ! Lang::has('audit.fields.'.$field)) {
                return null;
            }
            $names[] = __('audit.fields.'.$field);
        }

        return $names ? __('audit.changed', ['value' => implode(', ', $names)]) : '';
    }

    private function state(?string $subject, mixed $state): ?string
    {
        $prefix = self::STATES[$subject] ?? null;

        return $prefix ? $this->known($prefix, $state, 'audit.state') : null;
    }

    private function filters(mixed $filters): ?string
    {
        if (! is_array($filters)) {
            return null;
        }
        $date = fn ($value) => is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value);
        $place = array_filter([$filters['municipality'] ?? null, $filters['province'] ?? null], fn ($value) => is_string($value) && $value !== '');

        return implode(' · ', array_filter([
            $date($filters['from'] ?? null) && $date($filters['to'] ?? null) ? __('audit.period', ['from' => $filters['from'], 'to' => $filters['to']]) : null,
            $place ? implode(', ', $place) : null,
        ]));
    }

    /** One lookup per record type on the page. Records that are missing or not viewable get no link. */
    private function links(Collection $items): array
    {
        $links = [];
        foreach ($items->groupBy('subject_type') as $type => $group) {
            $ids = $group->pluck('subject_id')->unique();
            $farmer = fn ($query) => $query->whereHas('role', fn ($role) => $role->whereName('farmer'));
            $links[$type] = match ($type) {
                'User' => User::whereKey($ids)->tap($farmer)->pluck('id', 'id')->map(fn ($id) => route('admin.farmers.show', $id)),
                'AssociationMember' => AssociationMember::whereKey($ids)->where('position', 'member')->whereHas('user', $farmer)->pluck('user_id', 'id')->map(fn ($id) => route('admin.farmers.show', $id)),
                'Farm' => Farm::whereKey($ids)->whereHas('user', $farmer)->pluck('user_id', 'id')->map(fn ($id) => route('admin.farmers.show', $id)),
                'Association' => Association::whereKey($ids)->pluck('id', 'id')->map(fn ($id) => route('admin.associations.show', $id)),
                'AssistanceProgram' => AssistanceProgram::whereKey($ids)->pluck('id', 'id')->map(fn ($id) => route('admin.assistance.edit', $id)),
                'InfoMaterial' => InfoMaterial::whereKey($ids)->pluck('id', 'id')->map(fn ($id) => route('admin.materials.edit', $id)),
                'AssistanceApplication' => AssistanceApplication::whereKey($ids)->where('status', '!=', 'draft')->pluck('id', 'id')->map(fn ($id) => route('admin.applications.show', $id)),
                'IncomeLossReport' => IncomeLossReport::whereKey($ids)->where('status', '!=', 'draft')->pluck('id', 'id')->map(fn ($id) => route('admin.income-loss.show', $id)),
                'Subscription' => Subscription::whereKey($ids)->whereIn('status', ['pending', 'active'])->pluck('association_id', 'id')->map(fn ($id) => route('admin.subscriptions.index', ['association' => $id])),
                default => collect(),
            };
        }

        return $links;
    }
}
