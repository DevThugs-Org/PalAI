<?php

namespace App\Http\Controllers\Admin;

use App\Services\AdminOverviewService;

class DashboardController
{
    public function index(AdminOverviewService $overview)
    {
        return view('admin.dashboard', $overview->summary());
    }
}
