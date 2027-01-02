<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\FilterAuditRequest;
use App\Models\AuditLog;
use App\Services\AuditPresenter;
use Illuminate\Support\Carbon;

class AuditLogController
{
    public function index(FilterAuditRequest $request, AuditPresenter $presenter)
    {
        $filters = $request->validated();
        $items = AuditLog::with('actor:id,name')
            ->when($filters['action'] ?? null, fn ($q, $action) => $q->where('action', 'like', '%'.$action.'%'))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('created_at', '<', Carbon::parse($to)->addDay()->toDateString()))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.audit.index', ['items' => $items, 'rows' => $presenter->rows($items->items()), 'filters' => $filters, 'actions' => AuditPresenter::actions()]);
    }
}
