<?php

namespace App\Http\Controllers\Shared;

use Illuminate\Http\Request;

class NotificationController
{
    public function index(Request $request)
    {
        $view = $request->user()->role->name === 'admin' ? 'admin.notifications.index' : 'notifications';

        return view($view, ['items' => $request->user()->notifications()->paginate(20)]);
    }

    public function read(Request $request, string $id)
    {
        $request->user()->notifications()->findOrFail($id)->markAsRead();

        return back();
    }
}
