<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\CaptchaService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CaptchaController extends Controller
{
    public function __construct(
        protected CaptchaService $captcha
    ) {}

    /**
     * Serve a freshly generated captcha image and stash the expected
     * code (never the image itself) in the session for later verification.
     */
    public function image(Request $request): Response
    {
        $code = $this->captcha->generateCode();

        $request->session()->put('captcha_code', $code);
        $request->session()->put('captcha_expires_at', now()->addMinutes(5));

        return response($this->captcha->renderImage($code), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }
}
