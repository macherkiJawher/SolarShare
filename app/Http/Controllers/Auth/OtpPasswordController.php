<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompleteOtpPasswordResetRequest;
use App\Http\Requests\SendPasswordResetCodeRequest;
use App\Http\Requests\VerifyPasswordResetCodeRequest;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OtpPasswordController extends Controller
{
    public function requestForm(): View
    {
        return view('auth.passwords.email');
    }

    public function sendCode(SendPasswordResetCodeRequest $request, OtpService $otp): RedirectResponse
    {
        $email = $request->validated('email');
        $result = $otp->requestPasswordResetCode($email);

        if ($result['status'] === OtpService::RESULT_MAIL_UNAVAILABLE) {
            return redirect()
                ->route('password.request')
                ->withInput(['email' => $email])
                ->withErrors(['email' => 'La messagerie n’est pas configurée pour envoyer des codes. Contactez l’administrateur.']);
        }

        $this->rememberChallenge($request, $result, $email);

        return redirect()
            ->route('password.code')
            ->with('status', 'Si un compte correspond à cette adresse, un code de vérification a été envoyé.');
    }

    public function codeForm(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('password_otp_challenge_id')) {
            return redirect()->route('password.request');
        }

        return view('auth.passwords.code', [
            'resendAt' => (int) $request->session()->get('password_otp_resend_at', 0),
        ]);
    }

    public function resendCode(Request $request, OtpService $otp): RedirectResponse
    {
        $email = $request->session()->get('password_otp_email');
        if (! is_string($email) || $email === '') {
            return redirect()->route('password.request');
        }

        $result = $otp->requestPasswordResetCode($email);
        if ($result['status'] === OtpService::RESULT_MAIL_UNAVAILABLE) {
            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'La messagerie n’est pas configurée pour envoyer des codes. Contactez l’administrateur.']);
        }

        $this->rememberChallenge($request, $result, $email);

        $message = $result['status'] === OtpService::RESULT_COOLDOWN
            ? 'Veuillez patienter avant de demander un autre code.'
            : 'Si un compte correspond à cette adresse, un nouveau code a été envoyé.';

        return redirect()->route('password.code')->with('status', $message);
    }

    public function verifyCode(VerifyPasswordResetCodeRequest $request, OtpService $otp): RedirectResponse
    {
        $challengeId = $request->session()->get('password_otp_challenge_id');
        if (! is_string($challengeId)) {
            return redirect()->route('password.request');
        }

        $result = $otp->verifyPasswordResetCode($challengeId, $request->validated('code'));
        if ($result['status'] !== OtpService::RESULT_VERIFIED) {
            $message = match ($result['status']) {
                OtpService::RESULT_EXPIRED => 'Ce code a expiré. Demandez un nouveau code.',
                OtpService::RESULT_USED => 'Ce code a déjà été utilisé. Demandez un nouveau code.',
                OtpService::RESULT_LOCKED => 'Le nombre de tentatives est dépassé. Demandez un nouveau code.',
                default => 'Le code saisi est incorrect.',
            };

            return back()->withErrors(['code' => $message]);
        }

        $request->session()->regenerate();
        $request->session()->put('password_reset_challenge_id', $challengeId);
        $request->session()->put('password_reset_token', $result['reset_token']);
        $request->session()->forget([
            'password_otp_challenge_id',
            'password_otp_email',
            'password_otp_resend_at',
        ]);

        return redirect()->route('password.reset');
    }

    public function resetForm(Request $request, OtpService $otp): View|RedirectResponse
    {
        if (! $this->hasValidResetSession($request, $otp)) {
            $this->forgetResetSession($request);

            return redirect()->route('password.request')
                ->withErrors(['email' => 'L’étape de réinitialisation a expiré. Demandez un nouveau code.']);
        }

        return view('auth.passwords.reset');
    }

    public function resetPassword(CompleteOtpPasswordResetRequest $request, OtpService $otp): RedirectResponse
    {
        $success = $otp->completePasswordReset(
            $request->session()->get('password_reset_challenge_id'),
            $request->session()->get('password_reset_token'),
            $request->validated('password'),
        );

        if (! $success) {
            $this->forgetResetSession($request);

            return redirect()->route('password.request')
                ->withErrors(['email' => 'L’étape de réinitialisation a expiré. Demandez un nouveau code.']);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', 'Votre mot de passe a été réinitialisé. Vous pouvez maintenant vous connecter.');
    }

    private function rememberChallenge(Request $request, array $result, string $email): void
    {
        if ($result['challenge_id'] === null) {
            $request->session()->forget('password_otp_challenge_id');
        } else {
            $request->session()->put('password_otp_challenge_id', (string) $result['challenge_id']);
        }

        $request->session()->put('password_otp_email', $email);
        $request->session()->put(
            'password_otp_resend_at',
            time() + max(1, (int) $result['retry_after']),
        );
    }

    private function hasValidResetSession(Request $request, OtpService $otp): bool
    {
        $challengeId = $request->session()->get('password_reset_challenge_id');
        $resetToken = $request->session()->get('password_reset_token');

        return is_string($challengeId)
            && is_string($resetToken)
            && $otp->hasValidPasswordResetToken($challengeId, $resetToken);
    }

    private function forgetResetSession(Request $request): void
    {
        $request->session()->forget([
            'password_reset_challenge_id',
            'password_reset_token',
            'password_otp_challenge_id',
            'password_otp_email',
            'password_otp_resend_at',
        ]);
    }
}
