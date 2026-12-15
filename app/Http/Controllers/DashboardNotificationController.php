<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardNotificationController extends Controller
{
    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['last_read_notif_at' => now()])->save();

        return back();
    }
}
