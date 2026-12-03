<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $identifier = $request->validated('identifier');
        $password = $request->validated('password');
        $key = 'timebank-login:'.hash('sha256', $identifier.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'identifier' => 'Too many sign-in attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        $field = str_contains($identifier, '@') ? 'email' : 'username';
        if (strlen($password) > 72 || ! Auth::attempt([$field => $identifier, 'password' => $password])) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'identifier' => 'The email or username and password do not match.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->flash('status', 'You’re signed in.');

        return $this->intendedDestination($request);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home');
    }

    private function intendedDestination(Request $request): RedirectResponse
    {
        $intended = $request->session()->pull('url.intended');
        $admin = $request->user()->can('access-admin');
        $destination = $admin ? 'admin.overview' : 'workspace';
        if (! is_string($intended)) {
            return to_route($destination);
        }

        $path = Str::chopStart($intended, $request->getSchemeAndHttpHost());

        // Redirect only to a root-relative path on this origin.
        if (! preg_match('~^/(?!/)[^\\\\\x00-\x20\x7f]*$~D', $path)) {
            return to_route($destination);
        }

        $adminPath = preg_match('~^/admin(?:/|$)~', rawurldecode((string) parse_url($path, PHP_URL_PATH))) === 1;
        if ($adminPath !== $admin) {
            return to_route($destination);
        }

        return new RedirectResponse($path);
    }
}
