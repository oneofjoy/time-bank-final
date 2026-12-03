<?php

namespace App\Http\Controllers;

use App\Http\Requests\Workspace\ExploreSkillsRequest;
use App\Models\SkillCategory;
use App\Models\SkillOffering;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExploreSkillController extends Controller
{
    public function index(ExploreSkillsRequest $request): View
    {
        $filters = $request->validated();
        $query = SkillOffering::query()
            ->where('is_active', true)
            ->where('tutor_id', '!=', $request->user()->id)
            ->with(['category:id,name', 'tutor:id,name', 'tutor.profile:id,user_id,avatar_path']);

        if (filled($filters['q'] ?? null)) {
            $pattern = '%'.strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn (Builder $skills) => $skills
                ->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("description LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('tutor', fn (Builder $tutor) => $tutor->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])));
        }

        foreach (['category' => 'skill_category_id', 'level' => 'level', 'duration' => 'duration_minutes'] as $filter => $column) {
            if (filled($filters[$filter] ?? null)) {
                $query->where($column, $filters[$filter]);
            }
        }

        if (($filters['sort'] ?? null) === 'title') {
            $query->orderBy('title');
        }

        return view('workspace.explore', [
            'skills' => $query->latest('id')->paginate(9)->appends($filters),
            'categories' => SkillCategory::query()->orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, SkillOffering $skill): View
    {
        abort_unless($skill->is_active && $skill->tutor_id !== $request->user()->id, 404);
        $skill->load(['category:id,name', 'tutor:id,name', 'tutor.profile:id,user_id,avatar_path,bio']);
        $slots = $skill->tutor->availabilities()->open()->forDuration($skill->duration_minutes)
            ->orderBy('starts_at')->orderBy('id')->paginate(8);

        return view('workspace.explore-show', ['skill' => $skill, 'slots' => $slots]);
    }
}
