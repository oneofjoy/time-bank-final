<?php

namespace App\Http\Controllers;

use App\Http\Requests\Workspace\SaveSkillRequest;
use App\Models\SkillCategory;
use App\Models\SkillOffering;
use App\Models\User;
use App\Services\MemberImages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SkillOfferingController extends Controller
{
    public function index(Request $request): View
    {
        return view('workspace.skills', [
            'skills' => $request->user()->skillOfferings()->with('category')->withExists('bookings')->latest('id')->paginate(10),
        ]);
    }

    public function create(): View
    {
        return $this->form(new SkillOffering);
    }

    public function store(SaveSkillRequest $request, MemberImages $images): RedirectResponse
    {
        $skill = $this->save($request, $images, new SkillOffering);

        return to_route('workspace.skills.show', $skill)->with('status', 'Your skill was added.');
    }

    public function show(SkillOffering $skill): View
    {
        return view('workspace.skill-show', ['skill' => $skill->load('category')->loadExists('bookings')]);
    }

    public function edit(SkillOffering $skill): View
    {
        return $this->form($skill);
    }

    public function update(SaveSkillRequest $request, SkillOffering $skill, MemberImages $images): RedirectResponse
    {
        $this->save($request, $images, $skill);

        return to_route('workspace.skills.show', $skill)->with('status', 'Your skill was updated.');
    }

    public function status(Request $request, SkillOffering $skill): RedirectResponse
    {
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        DB::transaction(function () use ($skill, $data): void {
            $this->lockSkill($skill)->update($data);
        }, 3);

        return to_route('workspace.skills.show', $skill)
            ->with('status', $data['is_active'] ? 'Your skill is active.' : 'Your skill was deactivated.');
    }

    public function destroy(Request $request, SkillOffering $skill, MemberImages $images): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']]);
        $images->change('skill-covers', null, 'cover', function () use ($skill): ?string {
            $locked = $this->lockSkill($skill);
            if ($locked->bookings()->exists()) {
                throw ValidationException::withMessages(['confirm' => 'This skill has booking history. Deactivate it to hide it from Explore Skills.']);
            }

            $locked->delete();

            return $locked->cover_image_path;
        });

        return to_route('workspace.skills')->with('status', 'Your skill was deleted.');
    }

    public function cover(Request $request, SkillOffering $skill, MemberImages $images): StreamedResponse
    {
        abort_unless($skill->is_active || $request->user()->can('manage', $skill), 404);

        return $images->response('skill-covers', $skill->cover_image_path);
    }

    private function form(SkillOffering $skill): View
    {
        return view('workspace.skill-form', [
            'skill' => $skill,
            'categories' => SkillCategory::query()->orderBy('name')->get(),
        ]);
    }

    private function save(SaveSkillRequest $request, MemberImages $images, SkillOffering $skill): SkillOffering
    {
        $data = $request->safe()->only(['title', 'description', 'skill_category_id', 'level', 'duration_minutes', 'is_active']);
        $replace = $request->hasFile('cover') || $request->boolean('remove_cover');
        $saved = $skill;

        $images->change('skill-covers', $request->file('cover'), 'cover', function (?string $path) use ($request, $skill, $data, $replace, &$saved): ?string {
            $saved = $skill->exists ? $this->lockSkill($skill) : $request->user()->skillOfferings()->make();
            $previous = $saved->cover_image_path;
            $saved->fill($data);
            if ($replace) {
                $saved->cover_image_path = $path;
            }
            $saved->save();

            return $replace ? $previous : null;
        });

        return $saved;
    }

    private function lockSkill(SkillOffering $skill): SkillOffering
    {
        User::query()->lockForUpdate()->findOrFail($skill->tutor_id);

        return SkillOffering::query()->where('tutor_id', $skill->tutor_id)->lockForUpdate()->findOrFail($skill->id);
    }
}
