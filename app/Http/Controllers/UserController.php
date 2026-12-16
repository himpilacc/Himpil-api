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
        if ($request->has('email')) {
            $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        }
        $d = $request->validate([
            'name' => 'sometimes|required|string|max:100',
            'email' => 'sometimes|required|email|max:150|unique:users,email,'.$user->id,
            'current_password' => 'nullable|string',
            'role' => 'sometimes|required|in:admin,staff',
            'password' => 'sometimes|required|string|min:8',
            'disabled' => 'sometimes|required|boolean',
        ]);

        $isMe = $user->id === $request->user()->id;
        abort_if($isMe && (($d['disabled'] ?? false) || ($d['role'] ?? 'admin') !== 'admin'), 422,
            'You cannot disable or demote your own account');

        // Changing your own sign-in details needs your current password
        $changesLogin = isset($d['password']) || (isset($d['email']) && $d['email'] !== $user->email);
        abort_if($isMe && $changesLogin && ! Hash::check($d['current_password'] ?? '', $user->password), 422,
            'Your current password is wrong');
        unset($d['current_password']);

        if (isset($d['password'])) {
            $d['password'] = Hash::make($d['password']);
        }
        $user->forceFill($d)->save();

        // Sign out other devices if the sign-in details or access changed
        if ($user->wasChanged(['email', 'password', 'role', 'disabled'])) {
            $user->tokens()
                ->when($isMe, fn ($q) => $q->where('id', '!=', $request->user()->currentAccessToken()->id))
                ->delete();
        }

        return $this->shape($user);
    }
}
