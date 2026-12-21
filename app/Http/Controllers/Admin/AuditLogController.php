<?php

namespace App\Http\Controllers\Admin;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController
{
    public function index(Request $request)
    {
        $action = $request->string('action')->limit(100, '')->toString();

        return view('admin.audit.index', ['items' => AuditLog::when($action, fn ($q) => $q->where('action', 'like', '%'.$action.'%'))->latest('id')->paginate(30)->withQueryString()]);
    }
}
