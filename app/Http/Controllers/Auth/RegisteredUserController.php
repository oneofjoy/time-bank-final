<?php

namespace App\Http\Controllers\Auth;

use App\Enums\CreditMovement;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $minutes = config('timebank.starter_credit_minutes');
        if ($minutes < 1 || $minutes > 2147483647) {
            Log::error('The starter credit amount is outside the supported range.');
            $this->registrationFailed();
        }

        try {
            $user = DB::transaction(function () use ($request, $minutes): User {
                $user = User::create($request->safe()->only(['name', 'username', 'email']) + [
                    'password' => Hash::make($request->validated('password')),
                ]);
                $user->profile()->create();
                $wallet = $user->wallet()->forceCreate(['available_minutes' => $minutes]);
                $wallet->transactions()->forceCreate([
                    'type' => CreditMovement::StarterGrant,
                    'available_delta_minutes' => $minutes,
                    'reserved_delta_minutes' => 0,
                ]);

                return $user;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'registration' => 'That email or username is already in use. Try another or log in.',
            ]);
        } catch (QueryException $exception) {
            Log::error('Registration database transaction failed.', ['sqlstate' => $exception->getCode()]);
            $this->registrationFailed();
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return to_route('workspace')->with('status', 'Your TimeBank account is ready.');
    }

    private function registrationFailed(): never
    {
        throw ValidationException::withMessages([
            'registration' => 'We couldn’t create your account right now. Please try again later.',
        ]);
    }
}
