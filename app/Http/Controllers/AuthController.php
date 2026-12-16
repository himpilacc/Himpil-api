<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required']);

        $user = User::where('email', strtolower($data['email']))->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Invalid email or password'], 422);
        }
        if ($user->disabled) {
            return response()->json(['message' => 'This account is disabled'], 403);
        }

        return [
            'token' => $user->createToken('pos')->plainTextToken,
            'user' => $user->only('id', 'name', 'role'),
        ];
    }
}
