<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class UserController extends Controller
{
    public function index()
    {
        $users = User::orderBy('name')->get(['id', 'name', 'email', 'is_admin', 'created_at']);

        return Inertia::render('Users/Index', [
            'users' => $users,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users,email',
            'password' => ['required', Password::min(6)],
            'is_admin' => 'boolean',
        ]);

        DB::transaction(fn () => User::create([
            'name'              => $data['name'],
            'email'             => $data['email'],
            'password'          => $data['password'],
            'is_admin'          => $data['is_admin'] ?? false,
            'email_verified_at' => now(),
        ]));

        return back()->with('success', 'User berhasil ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users,email,' . $user->id,
            'password' => ['nullable', Password::min(6)],
            'is_admin' => 'boolean',
        ]);

        // Cegah admin mencabut status admin dirinya sendiri
        if ($user->id === auth()->id() && !($data['is_admin'] ?? false)) {
            return back()->with('error', 'Tidak bisa mencabut status admin dari akun sendiri.');
        }

        DB::transaction(function () use ($user, $data) {
            $update = [
                'name'     => $data['name'],
                'email'    => $data['email'],
                'is_admin' => $data['is_admin'] ?? false,
            ];
            if (!empty($data['password'])) {
                $update['password'] = $data['password'];
            }
            $user->update($update);
        });

        return back()->with('success', 'Data user berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak bisa menghapus akun sendiri.');
        }

        DB::transaction(fn () => $user->delete());

        return back()->with('success', 'User berhasil dihapus.');
    }
}
