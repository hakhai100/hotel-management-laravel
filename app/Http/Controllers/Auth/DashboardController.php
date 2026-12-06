<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function admin(Request $request)
    {
        return view('dashboard.index', [
            'roleTitle' => 'Admin Dashboard',
            'user' => $request->user(),
        ]);
    }

    public function cashier(Request $request)
    {
        return view('dashboard.index', [
            'roleTitle' => 'Cashier Dashboard',
            'user' => $request->user(),
        ]);
    }

    public function customer(Request $request)
    {
        return view('dashboard.index', [
            'roleTitle' => 'Customer Dashboard',
            'user' => $request->user(),
        ]);
    }
}