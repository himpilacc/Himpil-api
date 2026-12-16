<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->role === 'admin', 403, 'Admin only');
    }

    private function shape(User $u): array
    {
        return ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'disabled' => (bool) $u->disabled];
    }

    public function index(Request $request)
    {
        $this->adminOnly($request);

        return User::orderBy('id')->get()->map(fn (User $u) => $this->shape($u));
    }

    public function store(Request $request)
    {
        $this->adminOnly($request);
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $d = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin,staff',
        ]);

        $u = new User;
        $u->forceFill([...$d, 'password' => Hash::make($d['password']), 'disabled' => false])->save();

        return response()->json($this->shape($u), 201);
    }

    public function update(User $user, Request $request)
    {
        $this->adminOnly($request);
        $d = $request->validate([
            'name' => 'sometimes|required|string|max:100',
            'role' => 'sometimes|required|in:admin,staff',
            'password' => 'sometimes|required|string|min:8',
            'disabled' => 'sometimes|required|boolean',
        ]);

        $isMe = $user->id === $request->user()->id;
        abort_if($isMe && (($d['disabled'] ?? false) || ($d['role'] ?? 'admin') !== 'admin'), 422,
            'You cannot disable or demote your own account');

        if (isset($d['password'])) {
            $d['password'] = Hash::make($d['password']);
        }
        $user->forceFill($d)->save();

        // Sign the person out everywhere if their access changed
        if (! $isMe && ($user->wasChanged(['password', 'role', 'disabled']))) {
            $user->tokens()->delete();
        }

        return $this->shape($user);
    }
}
