<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\College;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PlatformController extends Controller
{
    public function switchTenant(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'college_id' => 'required|exists:colleges,id',
        ]);

        $college = College::findOrFail($data['college_id']);
        $request->session()->put('active_college_id', $college->id);

        AuditLog::create([
            'user_id' => Auth::id(),
            'college_id' => $college->id,
            'action' => 'TENANT_SWITCHED',
            'module' => 'Platform',
            'description' => "Switched active tenant context to {$college->name} ({$college->code}).",
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', "Switched active workspace to {$college->name}.");
    }

    public function updateSubscription(Request $request, College $college): RedirectResponse
    {
        $data = $request->validate([
            'subscription_status' => 'required|in:Active,Grace,Suspended',
            'subscription_expires_at' => 'nullable|date',
        ]);

        $college->update($data);

        AuditLog::create([
            'user_id' => Auth::id(),
            'college_id' => $college->id,
            'action' => 'SUBSCRIPTION_UPDATED',
            'module' => 'Platform',
            'description' => "Updated subscription for {$college->name} to {$data['subscription_status']}.",
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', "Subscription for {$college->name} updated to {$data['subscription_status']}.");
    }
}
