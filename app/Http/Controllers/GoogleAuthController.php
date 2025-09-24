<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirect()
    {
        return Socialite::driver("google")
            ->scopes(['openid', 'profile', 'email'])
            ->with(['access_type' => 'offline', 'prompt' => 'consent'])
            ->redirect();
    }

    public function callback()
    {
        $googleUser = Socialite::driver('google')->user();

        $user = User::where('provider', 'google')
            ->where('provider_id', $googleUser->getId())
            ->first();

        if (!$user && $googleUser->getEmail()) {
            $user = User::where('email', $googleUser->getEmail())->first();
        }

        if (!$user) {
            $user = User::create([
                'name'              => $googleUser->getName() ?: $googleUser->getNickname() ?: 'User',
                'email'             => $googleUser->getEmail(),
                'email_verified_at' => now(),
                'password'          => bcrypt(Str::random(32)),
                'provider'          => 'google',
                'provider_id'       => $googleUser->getId(),
                'avatar'            => $googleUser->getAvatar(),
                'google_refresh_token' => $googleUser->refreshToken ?? null,
                'last_login'        => now(),
            ]);

            $user->assignRole('user');
        } else {
            $user->forceFill([
                'provider'            => 'google',
                'provider_id'         => $googleUser->getId(),
                'avatar'              => $googleUser->getAvatar(),
                'google_refresh_token'=> $googleUser->refreshToken ?? $user->google_refresh_token,
                'last_login'          => now(),
            ])->save();
        }

        Auth::login($user, remember: true);

        return redirect()->intended('/dashboard');
    }
}
