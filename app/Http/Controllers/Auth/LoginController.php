<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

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
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    protected function attemptLogin(Request $request): bool
    {
        $user = User::query()
            ->where('email', $request->string('email')->toString())
            ->first();

        if ($user !== null && ! $user->is_active) {
            throw ValidationException::withMessages([
                $this->username() => 'Votre compte a été désactivé. Veuillez contacter l’administration.',
            ]);
        }

        return Auth::guard()->attempt(
            [
                'email' => $request->string('email')->toString(),
                'password' => $request->input('password'),
                'is_active' => true,
            ],
            $request->boolean('remember')
        );
    }

    protected function authenticated(Request $request, Authenticatable $user): ?RedirectResponse
    {
        if ($user instanceof User && $user->role === User::ROLE_ADMIN) {
            return redirect()->route('admin.dashboard');
        }

        return null;
    }
}
