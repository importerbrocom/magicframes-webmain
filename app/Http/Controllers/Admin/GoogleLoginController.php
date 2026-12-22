<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * "Continue with Google" for the admin login. Only an existing, active admin whose Google email is verified can sign in;
 * no account is created from Google. The button is shown only when the Google client ID and secret are configured.
 */
class GoogleLoginController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $cfg = config('services.google');
        abort_unless(filled($cfg['client_id'] ?? null) && filled($cfg['client_secret'] ?? null), 404);

        $state = Str::random(40);
        $request->session()->put('google_login_state', $state);

        return redirect('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => $cfg['client_id'],
            'redirect_uri' => $cfg['redirect'],
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]));
    }

    public function callback(Request $request): RedirectResponse
    {
        $cfg = config('services.google');
        abort_unless(filled($cfg['client_id'] ?? null) && filled($cfg['client_secret'] ?? null), 404);

        $expected = $request->session()->pull('google_login_state');
        if (! $expected || ! hash_equals($expected, (string) $request->query('state'))) {
            return redirect('/admin/login')->with('error', 'The Google sign-in expired. Please try again.');
        }
        if ($request->query('error') || ! $request->query('code')) {
            return redirect('/admin/login')->with('error', 'Google sign-in was cancelled.');
        }

        $token = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'code' => $request->query('code'),
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'redirect_uri' => $cfg['redirect'],
            'grant_type' => 'authorization_code',
        ]);
        $accessToken = $token->json('access_token');
        if (! $accessToken) {
            return redirect('/admin/login')->with('error', 'Google sign-in could not be completed. Please try again.');
        }

        $profile = Http::withToken($accessToken)->timeout(15)->get('https://openidconnect.googleapis.com/v1/userinfo')->json();
        $email = Str::lower((string) ($profile['email'] ?? ''));
        if ($email === '' || ! ($profile['email_verified'] ?? false)) {
            return redirect('/admin/login')->with('error', 'Please use a Google account with a verified email address.');
        }

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user || ! $user->is_active || ! $user->roles()->exists()) {
            return redirect('/admin/login')->with('error', 'This Google account does not have admin access.');
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect('/admin');
    }
}
