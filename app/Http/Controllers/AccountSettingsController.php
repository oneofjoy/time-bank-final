<?php

namespace App\Http\Controllers;

use App\Http\Requests\Workspace\UpdateAccountRequest;
use App\Http\Requests\Workspace\UpdatePasswordRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('workspace.settings', ['member' => $request->user()]);
    }

    public function update(UpdateAccountRequest $request): RedirectResponse
    {
        $memberId = $request->user()->id;
        $data = $request->safe()->only(['name', 'username', 'email']);

        try {
            DB::transaction(function () use ($request, $memberId, $data): void {
                $member = User::query()->lockForUpdate()->findOrFail($memberId);
                $member->fill($data);

                if ($member->isDirty(['username', 'email'])) {
                    $this->confirmPassword($member, $request->validated('current_password'), 'account');
                }
                if ($member->isDirty('email')) {
                    $member->email_verified_at = null;
                }

                $member->save();
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            $errors = [];
            foreach (['username', 'email'] as $field) {
                if (User::query()->whereKeyNot($memberId)->where($field, $data[$field])->exists()) {
                    $errors[$field] = 'This '.$field.' has already been taken.';
                }
            }
            if ($errors === []) {
                throw $exception;
            }
            throw ValidationException::withMessages($errors)->errorBag('account');
        }

        return to_route('workspace.settings')->with('status', 'Your account information was updated.');
    }

    public function password(UpdatePasswordRequest $request): RedirectResponse
    {
        $member = DB::transaction(function () use ($request): User {
            $member = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $this->confirmPassword($member, $request->validated('current_password'), 'password');
            $member->password = Hash::make($request->validated('password'));
            $member->setRememberToken(Str::random(60));
            $member->save();

            return $member;
        }, 3);

        Auth::setUser($member);
        $request->session()->regenerate(true);

        return to_route('workspace.settings')->with('status', 'Your password was changed.');
    }

    private function confirmPassword(User $member, ?string $password, string $bag): void
    {
        if ($password === null || strlen($password) > 72 || ! Hash::check($password, $member->getAuthPassword())) {
            throw ValidationException::withMessages(['current_password' => 'Enter your current password to confirm this change.'])->errorBag($bag);
        }
    }
}
