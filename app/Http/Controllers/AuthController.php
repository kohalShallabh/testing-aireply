<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6'
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password)
        ]);

        $token = JWTAuth::fromUser($user);
        $redirect = $request->input('redirect');

        if ($redirect) {
            return redirect()->away($redirect . '&token=' . urlencode($token));
        }
        return response()->json([
            'success' => true,
            'message' => 'Registered successfully',
            'token' => $token,
            'user' => $user
        ]);
    }

    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');

        if (!$token = JWTAuth::attempt($credentials)) {
            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        $redirect = $request->input('redirect');

        if ($redirect) {
            return response()->json([
                'success' => true,
                'message' => 'Login successful!',
                'redirect_url' => $redirect . '&token=' . $token
            ]);
        }

        return response()->json([
            'success' => true,
            'token' => $token,
            'user' => auth()->user()
        ]);
    }

    public function showRegisterForm(Request $request)
    {
        $redirect = $request->query('redirect');
        return view('auth.register', compact('redirect'));
    }

    public function showLoginForm(Request $request)
    {
        $redirect = $request->query('redirect');
        return view('auth.login', compact('redirect'));
    }
}
