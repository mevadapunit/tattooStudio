<?php
namespace App\Helper;

use Illuminate\Support\Facades\Session;

class CaptchaHelper
{
    public static function generateCaptcha()
    {
        $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $captcha = substr(str_shuffle($chars), 0, 6);
        Session::put('captcha_code', $captcha);
        return $captcha;
    }

    public static function refreshCaptcha()
    {
        return self::generateCaptcha();
    }

    public static function validateCaptcha($userInput)
    {
        $storedCaptcha = Session::get('captcha_code');
        return $userInput === $storedCaptcha;
    }
}