<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;

class SocialController extends Controller
{
    /**
     * Redirect to Google OAuth
     *
     * @param string $provider
     * @return \Illuminate\Http\Response
     */
    public function redirectToProvider($provider)
    {
        return Socialite::driver($provider)->redirect();
    }

    /**
     * Handle Google OAuth callback
     *
     * @param string $provider
     * @return \Illuminate\Http\Response
     */
    public function handleProviderCallback($provider)
    {
        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (\Exception $e) {
            return redirect('/login')->with('error', 'เกิดข้อผิดพลาดในการเข้าสู่ระบบด้วย ' . ucfirst($provider));
        }

        // ค้นหาหรือสร้างผู้ใช้
        $user = $this->findOrCreateUser($socialUser, $provider);

        // เข้าสู่ระบบ
        Auth::login($user, true);

        return redirect()->intended('/home');
    }

    /**
     * Find or create user
     *
     * @param $socialUser
     * @param string $provider
     * @return User
     */
    private function findOrCreateUser($socialUser, $provider)
    {
        // ค้นหาผู้ใช้ด้วย email
        $user = User::where('email', $socialUser->getEmail())->first();

        if ($user) {
            // อัพเดทข้อมูล provider
            $user->update([
                $provider . '_id' => $socialUser->getId(),
            ]);
            return $user;
        }

        // สร้างผู้ใช้ใหม่
        return User::create([
            'name' => $socialUser->getName(),
            'email' => $socialUser->getEmail(),
            'password' => Hash::make(Str::random(24)), // สร้าง password แบบสุ่ม
            $provider . '_id' => $socialUser->getId(),
            'email_verified_at' => now(),
        ]);
    }
}