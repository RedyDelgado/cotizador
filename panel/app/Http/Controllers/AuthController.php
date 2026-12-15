<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\GoogleIdToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login', ['googleClientId' => config('panel.app.google_client_ids')[0] ?? null]);
    }

    /** «Ingresar con Google»: solo entra quien ya es usuario del panel (no basta con tener Gmail). */
    public function google(Request $request): RedirectResponse
    {
        $data = $request->validate(['credential' => ['required', 'string', 'max:4096']]);
        try {
            $email = GoogleIdToken::email($data['credential']);
        } catch (RuntimeException) {
            return redirect()->route('login')->withErrors(['email' => 'Google no respondió. Inténtalo de nuevo.']);
        }
        $user = $email ? User::whereRaw('lower(email) = ?', [$email])->first() : null;
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'Esa cuenta de Google no tiene acceso al panel.']);
        }
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('subscribers.index'));
    }

    public function login(Request $request): RedirectResponse
    {
        // con Google configurado, el panel solo se abre con la cuenta de Google del administrador
        abort_if((bool) config('panel.app.google_client_ids'), 404);
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required']]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Correo o contraseña incorrectos.'])->onlyInput('email');
        }
        $request->session()->regenerate();

        return redirect()->intended(route('subscribers.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
