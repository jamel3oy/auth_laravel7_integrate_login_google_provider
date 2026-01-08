# การติดตั้ง Google Login สำหรับ Laravel 7

คู่มือฉบับสมบูรณ์สำหรับการเพิ่มระบบ Login ด้วย Google Provider เป็นทางเลือกเพิ่มเติมจาก Username/Password

## สารบัญ

1. [ติดตั้ง Laravel Socialite](#1-ติดตั้ง-laravel-socialite)
2. [ตั้งค่า Google Service Provider](#2-ตั้งค่า-google-service-provider)
3. [สร้าง SocialController](#3-สร้าง-socialcontroller)
4. [สร้าง Migration สำหรับ google_id](#4-สร้าง-migration-สำหรับ-google_id)
5. [อัพเดท User Model](#5-อัพเดท-user-model)
6. [เพิ่ม Routes](#6-เพิ่ม-routes)
7. [อัพเดท Login View](#7-อัพเดท-login-view)
8. [อัพเดท Register View](#8-อัพเดท-register-view)
9. [ตั้งค่า Environment Variables](#9-ตั้งค่า-environment-variables)
10. [การตั้งค่า Google OAuth Application](#10-การตั้งค่า-google-oauth-application)
11. [การทดสอบระบบ](#11-การทดสอบระบบ)

---

## 1. ติดตั้ง Laravel Socialite

```bash
composer require laravel/socialite
```

Laravel Socialite เป็น package ที่ช่วยให้เราสามารถทำ OAuth authentication กับ social providers ต่างๆ ได้ง่าย

---

## 2. ตั้งค่า Google Service Provider

แก้ไขไฟล์ `config/services.php` เพิ่มการตั้งค่า Google:

```php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // เพิ่มส่วนนี้
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URL'),
    ],

];
```

---

## 3. สร้าง SocialController

สร้างไฟล์ `app/Http/Controllers/Auth/SocialController.php`:

```php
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
```

### ฟีเจอร์ของ SocialController:

- **`redirectToProvider()`**: เปลี่ยนเส้นทางไปยัง Google OAuth
- **`handleProviderCallback()`**: จัดการ callback จาก Google
- **`findOrCreateUser()`**: ค้นหาหรือสร้างผู้ใช้ใหม่
- **Error Handling**: จัดการข้อผิดพลาดในกรณี OAuth ล้มเหลว
- **Account Linking**: เชื่อมโยงบัญชีเดิมกับ Google ถ้าอีเมลมีอยู่แล้ว

---

## 4. สร้าง Migration สำหรับ google_id

สร้าง migration:

```bash
php artisan make:migration add_google_id_to_users_table --table=users
```

แก้ไขไฟล์ migration `database/migrations/2026_01_08_014948_add_google_id_to_users_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddGoogleIdToUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id')->nullable()->after('email');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('google_id');
        });
    }
}
```

รัน migration:

```bash
php artisan migrate
```

---

## 5. อัพเดท User Model

แก้ไขไฟล์ `app/User.php` เพิ่ม `google_id` ใน `$fillable`:

```php
<?php

namespace App;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'email', 'password', 'google_id', // เพิ่ม google_id
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];
}
```

---

## 6. เพิ่ม Routes

แก้ไขไฟล์ `routes/web.php`:

```php
<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Auth::routes();

// Social Login Routes - เพิ่มส่วนนี้
Route::get('auth/{provider}', 'Auth\SocialController@redirectToProvider')->name('social.redirect');
Route::get('auth/{provider}/callback', 'Auth\SocialController@handleProviderCallback')->name('social.callback');

Route::get('/home', 'HomeController@index')->name('home');
```

### Route ที่เพิ่ม:

- **`auth/{provider}`**: เปลี่ยนเส้นทางไป OAuth provider
- **`auth/{provider}/callback`**: รับ callback จาก OAuth provider

---

## 7. อัพเดท Login View

แก้ไขไฟล์ `resources/views/auth/login.blade.php` เพิ่มปุ่ม Google Login:

```blade
@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">{{ __('Login') }}</div>

                <div class="card-body">
                    <form method="POST" action="{{ route('login') }}">
                        @csrf

                        <div class="form-group row">
                            <label for="email" class="col-md-4 col-form-label text-md-right">{{ __('E-Mail Address') }}</label>

                            <div class="col-md-6">
                                <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>

                                @error('email')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="password" class="col-md-4 col-form-label text-md-right">{{ __('Password') }}</label>

                            <div class="col-md-6">
                                <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" required autocomplete="current-password">

                                @error('password')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <div class="col-md-6 offset-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>

                                    <label class="form-check-label" for="remember">
                                        {{ __('Remember Me') }}
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="form-group row mb-0">
                            <div class="col-md-8 offset-md-4">
                                <button type="submit" class="btn btn-primary">
                                    {{ __('Login') }}
                                </button>

                                @if (Route::has('password.request'))
                                    <a class="btn btn-link" href="{{ route('password.request') }}">
                                        {{ __('Forgot Your Password?') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </form>

                    <!-- Social Login Section - เพิ่มส่วนนี้ -->
                    <div class="text-center mt-4">
                        <p class="mb-3">หรือเข้าสู่ระบบด้วย</p>
                        <a href="{{ route('social.redirect', 'google') }}" class="btn btn-danger btn-block">
                            <i class="fab fa-google me-2"></i> Login with Google
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
```

---

## 8. อัพเดท Register View

แก้ไขไฟล์ `resources/views/auth/register.blade.php` เพิ่มปุ่ม Google Register:

```blade
@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">{{ __('Register') }}</div>

                <div class="card-body">
                    <form method="POST" action="{{ route('register') }}">
                        @csrf

                        <div class="form-group row">
                            <label for="name" class="col-md-4 col-form-label text-md-right">{{ __('Name') }}</label>

                            <div class="col-md-6">
                                <input id="name" type="text" class="form-control @error('name') is-invalid @enderror" name="name" value="{{ old('name') }}" required autocomplete="name" autofocus>

                                @error('name')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="email" class="col-md-4 col-form-label text-md-right">{{ __('E-Mail Address') }}</label>

                            <div class="col-md-6">
                                <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email">

                                @error('email')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="password" class="col-md-4 col-form-label text-md-right">{{ __('Password') }}</label>

                            <div class="col-md-6">
                                <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" required autocomplete="new-password">

                                @error('password')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="password-confirm" class="col-md-4 col-form-label text-md-right">{{ __('Confirm Password') }}</label>

                            <div class="col-md-6">
                                <input id="password-confirm" type="password" class="form-control" name="password_confirmation" required autocomplete="new-password">
                            </div>
                        </div>

                        <div class="form-group row mb-0">
                            <div class="col-md-6 offset-md-4">
                                <button type="submit" class="btn btn-primary">
                                    {{ __('Register') }}
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Social Login Section - เพิ่มส่วนนี้ -->
                    <div class="text-center mt-4">
                        <p class="mb-3">หรือสมัครสมาชิกด้วย</p>
                        <a href="{{ route('social.redirect', 'google') }}" class="btn btn-danger btn-block">
                            <i class="fab fa-google me-2"></i> Register with Google
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
```

---

## 9. ตั้งค่า Environment Variables

แก้ไขไฟล์ `.env.example` เพิ่มตัวอย่างการตั้งค่า Google:

```env
APP_NAME=Laravel
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

LOG_CHANNEL=stack

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=root
DB_PASSWORD=

BROADCAST_DRIVER=log
CACHE_DRIVER=file
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
SESSION_LIFETIME=120

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS=null
MAIL_FROM_NAME="${APP_NAME}"

AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=

PUSHER_APP_ID=
PUSHER_APP_KEY=
PUSHER_APP_SECRET=
PUSHER_APP_CLUSTER=mt1

MIX_PUSHER_APP_KEY="${PUSHER_APP_KEY}"
MIX_PUSHER_APP_CLUSTER="${PUSHER_APP_CLUSTER}"

# เพิ่มส่วนนี้สำหรับ Google OAuth
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URL=http://localhost:8000/auth/google/callback
```

แก้ไขไฟล์ `.env` ของคุณเพิ่มค่าจริง:

```env
GOOGLE_CLIENT_ID=your_actual_google_client_id
GOOGLE_CLIENT_SECRET=your_actual_google_client_secret
GOOGLE_REDIRECT_URL=http://localhost:8000/auth/google/callback
```

---

## 10. การตั้งค่า Google OAuth Application

### ขั้นตอนการสร้าง Google OAuth Application:

1. **ไปที่ Google Cloud Console**
   - เข้าไปที่ [Google Cloud Console](https://console.cloud.google.com/)
   - สร้างโปรเจกต์ใหม่หรือเลือกโปรเจกต์ที่มีอยู่

2. **เปิดใช้งาน Google+ API**
   - ไปที่ "APIs & Services" > "Library"
   - ค้นหา "Google+ API" หรือ "Google People API"
   - คลิก "Enable"

3. **สร้าง OAuth 2.0 Client ID**
   - ไปที่ "APIs & Services" > "Credentials"
   - คลิก "Create Credentials" > "OAuth client ID"
   - เลือก "Web application"
   - ใส่ชื่อ (เช่น "Laravel App")

4. **ตั้งค่า Authorized redirect URIs**
   ```
   http://localhost:8000/auth/google/callback
   http://yourdomain.com/auth/google/callback (สำหรับ production)
   ```

5. **คัดลอก Client ID และ Client Secret**
   - นำไปใส่ในไฟล์ `.env`

### ตัวอย่างการตั้งค่า:

```env
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URL=http://localhost:8000/auth/google/callback
```

---

## 11. การทดสอบระบบ

### ขั้นตอนการทดสอบ:

1. **รันเซิร์ฟเวอร์**
   ```bash
   php artisan serve
   ```

2. **ทดสอบหน้า Login**
   - ไปที่ `http://localhost:8000/login`
   - คุณจะเห็นปุ่ม "Login with Google" สีแดง

3. **ทดสอบหน้า Register**
   - ไปที่ `http://localhost:8000/register`
   - คุณจะเห็นปุ่ม "Register with Google" สีแดง

4. **ทดสอบ Google Login**
   - คลิกปุ่ม "Login with Google"
   - จะเปลี่ยนเส้นทางไป Google OAuth
   - เลือกบัญชี Google
   - จะกลับมาที่เว็บไซต์และเข้าสู่ระบบอัตโนมัติ

### สิ่งที่ควรตรวจสอบ:

- [ ] ปุ่ม Google Login แสดงในหน้า login
- [ ] ปุ่ม Google Register แสดงในหน้า register
- [ ] การเปลี่ยนเส้นทางไป Google OAuth ทำงานได้
- [ ] การสร้างบัญชีใหม่จาก Google ทำงานได้
- [ ] การเชื่อมโยงบัญชีเดิมกับ Google ทำงานได้
- [ ] การเข้าสู่ระบบหลัง OAuth สำเร็จ

---

## ฟีเจอร์ของระบบ

### ✅ ความสามารถหลัก:

1. **Dual Authentication**
   - Login ด้วย Username/Password (เดิม)
   - Login ด้วย Google OAuth (ใหม่)

2. **Account Management**
   - สร้างบัญชีใหม่ด้วย Google อัตโนมัติ
   - เชื่อมโยงบัญชีเดิมกับ Google (ถ้าอีเมลตรงกัน)
   - Email verification อัตโนมัติสำหรับบัญชี Google

3. **Security Features**
   - Password สุ่มสำหรับบัญชีที่สร้างจาก Google
   - Error handling สำหรับกรณี OAuth ล้มเหลว
   - Session management ที่ปลอดภัย

4. **User Experience**
   - UI ที่สะอาดและใช้งานง่าย
   - ข้อความแสดงสถานะเป็นภาษาไทย
   - การเปลี่ยนเส้นทางที่เหมาะสม

### 🔧 การปรับแต่งเพิ่มเติม:

1. **เพิ่ม Provider อื่นๆ**
   - Facebook, Twitter, GitHub, etc.
   - แก้ไข SocialController เพื่อรองรับ provider หลายตัว

2. **ปรับปรุง UI**
   - เพิ่มไอคอน Font Awesome
   - ปรับแต่ง CSS สำหรับปุ่ม social login
   - เพิ่ม loading state

3. **เพิ่ม Validation**
   - ตรวจสอบข้อมูลจาก social provider
   - จัดการกรณีอีเมลว่าง หรือข้อมูลไม่ครบ

4. **Logging และ Analytics**
   - บันทึก social login events
   - ติดตาม conversion rate
   - Monitor OAuth errors

---

## การแก้ไขปัญหาที่พบบ่อย

### 1. Google OAuth Error

```
Error 400: redirect_uri_mismatch
```

**วิธีแก้:**
- ตรวจสอบ redirect URL ใน Google Cloud Console
- ต้องตรงกับ `GOOGLE_REDIRECT_URL` ในไฟล์ `.env`

### 2. Missing Email Permission

```
Error: email scope not granted
```

**วิธีแก้:**
- ตรวจสอบ scope ใน Google Cloud Console
- เพิ่ม email และ profile scope

### 3. Database Error

```
SQLSTATE[42S22]: Column not found: google_id
```

**วิธีแก้:**
- รัน migration: `php artisan migrate`
- ตรวจสอบว่า migration ถูกสร้างและรันแล้ว

### 4. Class Not Found

```
Class 'Laravel\Socialite\Facades\Socialite' not found
```

**วิธีแก้:**
- ติดตั้ง Laravel Socialite: `composer require laravel/socialite`
- Clear cache: `php artisan config:cache`

---

## สรุป

การติดตั้ง Google Login สำเร็จแล้ว! ระบบของคุณตอนนี้รองรับ:

- ✅ Login/Register ด้วย Username/Password
- ✅ Login/Register ด้วย Google OAuth
- ✅ Account linking อัตโนมัติ
- ✅ Security และ error handling
- ✅ UI ที่ใช้งานง่าย

---

**สร้างเมื่อ:** 8 มกราคม 2026  
**Version:** Laravel 7.29  
**Author:** GitHub Copilot