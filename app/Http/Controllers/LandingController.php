<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Support\Facades\Auth;

class LandingController extends Controller
{
    public function index()
    {
        // Les utilisateurs connectés vont directement à leur espace.
        if (Auth::check()) {
            return redirect(Auth::user()->is_admin ? '/admin' : '/portal');
        }

        return view('landing', [
            'plans' => Plan::where('is_active', true)->orderBy('sort_order')->orderBy('price')->get(),
            'suspendDays' => (int) config('services.monflow.suspend_delay_days', 7),
            'deleteDays' => (int) config('services.monflow.delete_delay_days', 30),
        ]);
    }
}
