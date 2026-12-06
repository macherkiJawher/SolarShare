<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\VerifyEmailCodeRequest;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationCodeController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        return view('auth.verify', [
            'resendAt' => (int) $request->session()->get('email_otp_resend_at', 0),
        ]);
    }

    public function verify(VerifyEmailCodeRequest $request, OtpService $otp): RedirectResponse
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        $result = $otp->verifyEmailCode($user, $request->validated('code'));
        if ($result === OtpService::RESULT_VERIFIED) {
            $request->session()->forget('email_otp_resend_at');

            return redirect()->route('home')->with('success', 'Votre adresse e-mail a été vérifiée.');
        }

        $message = match ($result) {
            OtpService::RESULT_EXPIRED => 'Ce code a expiré. Demandez un nouveau code.',
            OtpService::RESULT_USED => 'Ce code a déjà été utilisé. Demandez un nouveau code.',
            OtpService::RESULT_LOCKED => 'Le nombre de tentatives est dépassé. Demandez un nouveau code.',
            default => 'Le code saisi est incorrect.',
        };

        return back()->withErrors(['code' => $message]);
    }

    public function resend(Request $request, OtpService $otp): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        $result = $otp->sendEmailVerificationCode($user);

        if ($result['status'] === OtpService::RESULT_MAIL_UNAVAILABLE) {
            $request->session()->forget('email_otp_resend_at');

            return back()->with('error', 'La messagerie n’est pas configurée pour envoyer des codes. Contactez l’administrateur.');
        }

        $request->session()->put(
            'email_otp_resend_at',
            time() + max(1, (int) $result['retry_after']),
        );

        $message = $result['status'] === OtpService::RESULT_COOLDOWN
            ? 'Veuillez patienter avant de demander un autre code.'
            : 'Si l’envoi est disponible, un nouveau code a été envoyé à votre adresse.';

        return back()->with('status', $message);
    }
}
