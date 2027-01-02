<?php

namespace App\Http\Requests\Admin;

use App\Domain\Assistance\Enums\LossCause;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class FilterReviewsRequest extends FormRequest
{
    private const WAITING = ['submitted', 'under_review'];

    protected function prepareForValidation(): void
    {
        $this->redirectRoute = $this->route()->getName();
    }

    public function statuses(): array
    {
        return $this->routeIs('admin.applications.index')
            ? [...self::WAITING, 'approved', 'rejected', 'withdrawn']
            : [...self::WAITING, 'verified', 'returned', 'rejected'];
    }

    public function rules(): array
    {
        $search = ['q' => 'nullable|string|max:100'];
        if ($this->routeIs('admin.assistance.index')) {
            return $search + ['state' => 'nullable|in:open,closed,upcoming'];
        }

        return $search + [
            'status' => ['nullable', Rule::in(['needs_action', ...$this->statuses()])],
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($this->filled('from') ? '|after_or_equal:from' : ''),
        ] + ($this->routeIs('admin.applications.index') ? ['program' => 'nullable|integer|exists:assistance_programs,id'] : ['cause' => ['nullable', Rule::enum(LossCause::class)]]);
    }

    public function pattern(): string
    {
        return '%'.strtr($this->validated('q') ?? '', ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
    }

    public function queue(Builder $query): array
    {
        $application = $this->routeIs('admin.applications.index');
        $filters = $this->validated();
        $status = $filters['status'] ?? 'needs_action';
        $waiting = $status === 'needs_action';
        if ($this->filled('q')) {
            $query->where(function ($q) use ($filters) {
                $q->whereHas('user', fn ($u) => $u->whereRaw("name LIKE ? ESCAPE '!'", [$this->pattern()]));
                if (preg_match('/^#?([0-9]{1,18})$/D', $filters['q'], $m)) {
                    $q->orWhere('id', $m[1]);
                }
            });
        }
        if (isset($filters['program'])) {
            $query->where('assistance_program_id', $filters['program']);
        }
        if (isset($filters['cause'])) {
            $query->where('cause', $filters['cause']);
        }
        $date = $application ? 'submitted_at' : 'occurred_on';
        if (isset($filters['from'])) {
            $query->where($date, '>=', $filters['from']);
        }
        if (isset($filters['to'])) {
            $query->where($date, '<', Carbon::parse($filters['to'])->addDay()->toDateString());
        }
        // Counted before the status filter, so each card shows what its link lists.
        $totals = (clone $query)->setEagerLoads([])->toBase()->select('status')->selectRaw('count(*) as amount')->groupBy('status')->pluck('amount', 'status')->all();
        $totals['needs_action'] = array_sum(array_intersect_key($totals, array_flip(self::WAITING)));
        $query->whereIn('status', $waiting ? self::WAITING : [$status]);
        $direction = $waiting || in_array($status, self::WAITING, true) ? 'asc' : 'desc';
        $items = $query->orderBy($application ? 'submitted_at' : 'updated_at', $direction)->orderBy('id', $direction)->paginate(15)->withQueryString();
        $states = ['needs_action' => __('admin.needs')];
        foreach ($this->statuses() as $value) {
            $states[$value] = __('assistance.'.$value);
        }

        return compact('items', 'states', 'filters', 'application', 'totals');
    }
}
