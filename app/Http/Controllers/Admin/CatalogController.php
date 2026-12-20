<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SkillLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Requests\Admin\MonitorRequest;
use App\Models\SkillCategory;
use App\Models\SkillOffering;
use App\Models\User;
use App\Support\WorkspaceTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function categories(MonitorRequest $request): View
    {
        $q = $request->validated('q');
        $records = SkillCategory::query()->withCount('offerings')
            ->when($q !== null, fn (Builder $query) => $query->where(fn (Builder $match) => $match->whereLike('name', '%'.$q.'%')->orWhereLike('slug', '%'.$q.'%')))
            ->orderBy('name')->orderBy('id')->paginate(20)->appends($request->validated())
            ->through(fn (SkillCategory $category) => [
                [$category->name, route('admin.categories.show', $category)],
                $category->slug,
                $category->offerings_count,
            ]);

        return view('admin.list', [
            'title' => 'Skill categories',
            'searchLabel' => 'Name or slug',
            'columns' => ['Category', 'Slug', 'Offerings'],
            'records' => $records,
            'primaryAction' => ['Create category', route('admin.categories.create')],
        ]);
    }

    public function create(): View
    {
        return view('admin.category-form', ['category' => new SkillCategory, 'title' => 'Create category']);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = SkillCategory::create($request->validated());

        return to_route('admin.categories.show', $category)->with('status', 'Category created.');
    }

    public function category(SkillCategory $category): View
    {
        $category->loadCount('offerings');

        return view('admin.category', compact('category'));
    }

    public function edit(SkillCategory $category): View
    {
        return view('admin.category-form', ['category' => $category, 'title' => 'Edit category']);
    }

    public function update(CategoryRequest $request, SkillCategory $category): RedirectResponse
    {
        $category->update($request->validated());

        return to_route('admin.categories.show', $category)->with('status', 'Category updated.');
    }

    public function destroy(SkillCategory $category): RedirectResponse
    {
        request()->validate(['confirm' => ['accepted']]);

        try {
            DB::transaction(function () use ($category): void {
                $locked = SkillCategory::query()->lockForUpdate()->findOrFail($category->id);
                if ($locked->offerings()->exists()) {
                    throw ValidationException::withMessages(['category' => 'Move its offerings to another category before deleting this one.']);
                }

                $locked->delete();
            }, 3);
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }

            throw ValidationException::withMessages(['category' => 'This category is still referenced and could not be deleted.']);
        }

        return to_route('admin.categories.index')->with('status', 'Category deleted.');
    }

    public function offerings(MonitorRequest $request): View
    {
        $filters = $request->validated();
        $records = SkillOffering::query()->with(['tutor:id,name,username', 'category:id,name'])->withCount('bookings')
            ->when($filters['q'] ?? null, fn (Builder $query, string $q) => $query->where(fn (Builder $match) => $match
                ->whereLike('title', '%'.$q.'%')->orWhereHas('tutor', fn (Builder $tutor) => $tutor->whereLike('name', '%'.$q.'%')->orWhereLike('username', '%'.$q.'%'))))
            ->when($filters['filter'] ?? null, fn (Builder $query, string $status) => $query->where('is_active', $status === 'active'))
            ->when($filters['category'] ?? null, fn (Builder $query, $category) => $query->where('skill_category_id', $category))
            ->when($filters['level'] ?? null, fn (Builder $query, string $level) => $query->where('level', $level))
            ->latest('id')->paginate(20)->appends($filters)
            ->through(fn (SkillOffering $skill) => [
                [$skill->title, route('admin.offerings.show', $skill)], $skill->tutor->name,
                $skill->category->name, ucfirst($skill->level->value), $skill->duration_minutes.' min',
                $skill->is_active ? 'Active' : 'Inactive', $skill->bookings_count, WorkspaceTime::format($skill->created_at, 'Y-m-d'),
            ]);

        return view('admin.list', [
            'title' => 'Skill offerings', 'searchLabel' => 'Title or tutor',
            'columns' => ['Offering', 'Tutor', 'Category', 'Level', 'Duration', 'Status', 'Bookings', 'Created'],
            'records' => $records,
            'selects' => [
                'filter' => ['Status', ['active' => 'Active', 'inactive' => 'Inactive']],
                'category' => ['Category', SkillCategory::query()->orderBy('name')->pluck('name', 'id')->all()],
                'level' => ['Level', collect(SkillLevel::cases())->mapWithKeys(fn ($level) => [$level->value => ucfirst($level->value)])->all()],
            ],
        ]);
    }

    public function offering(SkillOffering $skill): View
    {
        $skill->load(['tutor:id,name', 'category:id,name'])->loadCount('bookings');

        return view('admin.offering', compact('skill'));
    }

    public function deactivate(SkillOffering $skill): RedirectResponse
    {
        request()->validate(['confirm' => ['accepted']]);

        DB::transaction(function () use ($skill): void {
            User::query()->lockForUpdate()->findOrFail($skill->tutor_id);
            SkillOffering::query()->lockForUpdate()->findOrFail($skill->id)->update(['is_active' => false]);
        }, 3);

        return to_route('admin.offerings.show', $skill)->with('status', 'Offering deactivated.');
    }
}
