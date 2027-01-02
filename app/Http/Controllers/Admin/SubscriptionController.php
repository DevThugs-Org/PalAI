<?php

namespace App\Http\Controllers\Admin;

use App\Models\Subscription;
use Illuminate\Http\Request;

class SubscriptionController
{
    public function index(Request $request)
    {
        $filters = $request->validate(['association' => 'nullable|integer|min:1']);

        return view('admin.subscriptions.index', ['payments' => Subscription::with('association')->whereIn('status', ['pending', 'active'])->when($filters['association'] ?? null, fn ($q, $id) => $q->where('association_id', $id))->latest('id')->paginate(15)->withQueryString()]);
    }
}
