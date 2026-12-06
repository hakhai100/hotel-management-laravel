<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function index()
    {
        $users = User::withCount('bookings')->latest()->get();

        return view('users.index', compact('users'));
    }

    public function show(User $user)
    {
        $user->load(['bookings' => fn ($q) => $q->with('room')->latest()]);

        return view('users.show', compact('user'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role_name' => ['required', 'in:Admin,Cashier,Customer'],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role_name' => $validated['role_name'],
        ]);

        return back()->with('success', 'បានបង្កើតគណនីអ្នកប្រើប្រាស់ថ្មីដោយជោគជ័យ។');
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['nullable', 'string', 'min:8'],
            'role_name' => ['required', 'in:Admin,Cashier,Customer'],
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role_name' => $validated['role_name'],
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()->route('users.index')->with('success', 'បានកែប្រែព័ត៌មានអ្នកប្រើប្រាស់ដោយជោគជ័យ។');
    }

    public function updateRole(Request $request, User $user)
    {
        $validated = $request->validate([
            'role_name' => ['required', 'in:Admin,Cashier,Customer'],
        ]);

        $user->update($validated);

        return back()->with('success', 'បានកែប្រែ Role អ្នកប្រើប្រាស់។');
    }

    public function destroy(Request $request, User $user)
    {
        if ($request->user()->id === $user->id) {
            return back()->withErrors(['user' => 'អ្នកមិនអាចលុបគណនីដែលកំពុង Login ផ្ទាល់ខ្លួនបានទេ។']);
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'បានលុបគណនីអ្នកប្រើប្រាស់ដោយជោគជ័យ។');
    }
}