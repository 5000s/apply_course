<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    /**
     * หน้าเข้าสู่ระบบด้วยอีเมล+รหัสผ่านสำหรับแอดมิน/editor (หน้า /login ของศิษย์ไม่มีช่องรหัสผ่านแล้ว)
     * ฟอร์มส่งไปที่ POST /login เดิม
     */
    public function showStaffLoginForm()
    {
        return view('auth.login', ['staff' => true]);
    }
}
