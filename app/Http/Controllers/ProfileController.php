<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request, OtpService $otp): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $emailChanged = $user->email !== $data['email'];

        $user->fill($data);
        if ($emailChanged) {
            $user->email_verified_at = null;
        }
        $user->save();

        if ($emailChanged) {
            $result = $otp->sendEmailVerificationCode($user);

            if ($result['status'] === OtpService::RESULT_MAIL_UNAVAILABLE) {
                $request->session()->forget('email_otp_resend_at');

                return redirect()
                    ->route('verification.notice')
                    ->with('warning', 'Profil mis à jour. Configurez un transport SMTP pour recevoir le code de vérification.');
            }

            $request->session()->put(
                'email_otp_resend_at',
                time() + max(1, (int) $result['retry_after']),
            );

            return redirect()
                ->route('verification.notice')
                ->with('success', 'Profil mis à jour. Un code a été envoyé à votre nouvelle adresse e-mail.');
        }

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Votre profil a été mis à jour.');
    }

    public function changePassword(ChangePasswordRequest $request): RedirectResponse
    {
        $request->user()->forceFill([
            'password' => Hash::make($request->validated('password')),
        ])->save();

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Votre mot de passe a été modifié.');
    }
}
