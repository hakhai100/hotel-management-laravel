<?php

namespace App\Http\Controllers;

use App\Models\User;

class CustomerController extends Controller
{
    public function index()
    {
        $customers = User::where('role_name', 'Customer')->latest()->get();

        return view('customers.index', compact('customers'));
    }
}