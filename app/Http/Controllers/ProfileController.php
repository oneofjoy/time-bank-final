<?php

namespace App\Http\Controllers;

use App\Http\Requests\Workspace\UpdateProfileRequest;
use App\Models\User;
use App\Services\MemberImages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('workspace.profile', ['member' => $request->user()->loadMissing('profile')]);
    }

    public function update(UpdateProfileRequest $request, MemberImages $images): RedirectResponse
    {
        $member = $request->user();
        $replaceAvatar = $request->hasFile('avatar') || $request->boolean('remove_avatar');

        $images->change('avatars', $request->file('avatar'), 'avatar', function (?string $path) use ($request, $member, $replaceAvatar): ?string {
            $lockedMember = User::query()->lockForUpdate()->findOrFail($member->id);
            $lockedMember->update(['name' => $request->validated('name')]);

            $profile = $lockedMember->profile()->firstOrNew();
            $previous = $profile->avatar_path;
            $profile->bio = $request->validated('bio');
            if ($replaceAvatar) {
                $profile->avatar_path = $path;
            }
            $profile->save();

            return $replaceAvatar ? $previous : null;
        });

        return to_route('workspace.profile')->with('status', 'Your profile was updated.');
    }

    public function avatar(Request $request, User $member, MemberImages $images): StreamedResponse
    {
        abort_unless($request->user()->is($member) || $member->skillOfferings()->where('is_active', true)->exists(), 404);

        return $images->response('avatars', $member->profile?->avatar_path);
    }
}
