<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountRole;
use App\Enums\BookingStatus;
use App\Enums\CreditMovement;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MonitorRequest;
use App\Models\Booking;
use App\Models\CreditTransaction;
use App\Models\User;
use App\Services\Admin\IntegrityAudit;
use App\Services\Admin\StorageAudit;
use App\Support\WorkspaceTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class MonitorController extends Controller
{
    public function users(MonitorRequest $request): View
    {
        $filters = $request->validated();
        $records = User::query()->select(['id', 'name', 'username', 'email', 'role', 'created_at'])
            ->when($filters['q'] ?? null, fn (Builder $query, string $q) => $query->where(fn (Builder $match) => $this->nameSearch($match, $q)->orWhereLike('email', '%'.$q.'%')))
            ->when($filters['filter'] ?? null, fn (Builder $query, string $role) => $query->where('role', $role))
            ->latest('id')->paginate(20)->appends($filters)
            ->through(fn (User $user) => [[$user->name, route('admin.users.show', $user)], $user->username, $user->email, ucfirst($user->role->value), WorkspaceTime::format($user->created_at, 'Y-m-d')]);

        return view('admin.list', [
            'title' => 'Users', 'searchLabel' => 'Name, username, or email', 'records' => $records,
            'columns' => ['Name', 'Username', 'Email', 'Role', 'Joined'],
            'selects' => ['filter' => ['Role', collect(AccountRole::cases())->mapWithKeys(fn ($role) => [$role->value => ucfirst($role->value)])->all()]],
        ]);
    }

    public function user(User $user): View
    {
        $user->loadCount(['skillOfferings', 'learningBookings', 'teachingBookings', 'uploadedMaterials']);

        return view('admin.detail', [
            'title' => $user->name, 'parent' => ['Users', 'admin.users.index'],
            'facts' => [
                'Username' => $user->username, 'Email' => $user->email, 'Role' => ucfirst($user->role->value), 'Joined' => WorkspaceTime::format($user->created_at, 'Y-m-d'),
                'Skill offerings' => $user->skill_offerings_count, 'Learning bookings' => $user->learning_bookings_count,
                'Teaching bookings' => $user->teaching_bookings_count, 'Materials uploaded' => $user->uploaded_materials_count,
            ],
        ]);
    }

    public function bookings(MonitorRequest $request): View
    {
        $filters = $request->validated();
        $query = Booking::query()->with(['learner:id,name', 'tutor:id,name'])
            ->when($filters['q'] ?? null, fn (Builder $query, string $q) => $query->where(function (Builder $match) use ($q): void {
                $match->whereLike('skill_title', '%'.$q.'%')
                    ->orWhereHas('learner', fn (Builder $learner) => $this->nameSearch($learner, $q))
                    ->orWhereHas('tutor', fn (Builder $tutor) => $this->nameSearch($tutor, $q));
                if (ctype_digit($q) && strlen($q) <= 18) {
                    $match->orWhere('id', $q);
                }
            }))
            ->when($filters['filter'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status));

        $records = $this->dates($query, 'starts_at', $filters)->latest('starts_at')->latest('id')->paginate(20)->appends($filters)
            ->through(fn (Booking $booking) => [
                ['#'.$booking->id.' '.$booking->skill_title, route('admin.bookings.show', $booking)],
                $booking->learner->name, $booking->tutor->name, WorkspaceTime::format($booking->starts_at),
                $booking->duration_minutes.' min', $booking->status->label(),
            ]);

        return view('admin.list', [
            'title' => 'Bookings and sessions', 'searchLabel' => 'Booking ID, skill, learner, or tutor', 'records' => $records,
            'columns' => ['Booking', 'Learner', 'Tutor', 'Scheduled start', 'Duration', 'Status'],
            'selects' => ['filter' => ['Status', collect(BookingStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()])->all()]],
            'dateFilter' => true,
        ]);
    }

    public function booking(Booking $booking): View
    {
        $booking->load(['learner:id,name', 'tutor:id,name', 'learningSession:booking_id,started_at,ended_at,confirmed_at,billed_minutes']);

        return view('admin.detail', [
            'title' => 'Booking #'.$booking->id,
            'parent' => ['Bookings and sessions', 'admin.bookings.index'],
            'facts' => [
                'Skill' => $booking->skill_title, 'Learner' => $booking->learner->name, 'Tutor' => $booking->tutor->name,
                'Status' => $booking->status->label(), 'Starts' => WorkspaceTime::format($booking->starts_at),
                'Ends' => WorkspaceTime::format($booking->ends_at),
                'Duration and booked cost' => $booking->duration_minutes.' min',
                'Billable minutes' => $booking->billedMinutes(),
                'Outstanding reserve' => $booking->creditTransactions()->sum('reserved_delta_minutes').' min',
                'Started' => WorkspaceTime::format($booking->learningSession?->started_at),
                'Ended' => WorkspaceTime::format($booking->learningSession?->ended_at),
                'Confirmed' => WorkspaceTime::format($booking->learningSession?->confirmed_at),
                'Cancelled' => WorkspaceTime::format($booking->cancelled_at),
            ],
        ]);
    }

    public function credits(MonitorRequest $request, IntegrityAudit $audit): View
    {
        $filters = $request->validated();
        $query = CreditTransaction::query()->with('wallet.user:id,name,username')
            ->when($filters['q'] ?? null, fn (Builder $query, string $q) => $query->where(function (Builder $match) use ($q): void {
                $match->whereHas('wallet.user', fn (Builder $user) => $this->nameSearch($user, $q));
                if (ctype_digit($q) && strlen($q) <= 18) {
                    $match->orWhere('id', $q)->orWhere('booking_id', $q)->orWhere('wallet_id', $q);
                }
            }))
            ->when($filters['filter'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type));

        $records = $this->dates($query, 'created_at', $filters)->latest('created_at')->latest('id')->paginate(20)->appends($filters)
            ->through(fn (CreditTransaction $entry) => [
                '#'.$entry->id, $entry->wallet->user->name.' · #'.$entry->wallet_id, $entry->type->label(),
                $entry->available_delta_minutes, $entry->reserved_delta_minutes,
                $entry->booking_id ? ['#'.$entry->booking_id, route('admin.bookings.show', $entry->booking_id)] : null,
                WorkspaceTime::format($entry->created_at),
            ]);

        return view('admin.list', [
            'title' => 'Credit transactions', 'searchLabel' => 'Member, transaction ID, wallet ID, or booking ID',
            'records' => $records, 'columns' => ['Transaction', 'Member and wallet', 'Movement', 'Available Δ min', 'Reserved Δ min', 'Booking', 'Recorded'],
            'selects' => ['filter' => ['Type', collect(CreditMovement::cases())->mapWithKeys(fn ($type) => [$type->value => $type->label()])->all()]],
            'dateFilter' => true, 'summary' => $audit->totals(), 'primaryAction' => ['Integrity audit', route('admin.credits.integrity')],
        ]);
    }

    public function integrity(IntegrityAudit $audit): View
    {
        return view('admin.integrity', ['findings' => $audit->findings()]);
    }

    public function storage(StorageAudit $audit): View
    {
        return view('admin.storage', ['report' => $audit->run()]);
    }

    private function nameSearch(Builder $query, string $q): Builder
    {
        return $query->whereLike('name', '%'.$q.'%')->orWhereLike('username', '%'.$q.'%');
    }

    private function dates(Builder $query, string $column, array $filters): Builder
    {
        return $query->when($filters['from'] ?? null, fn (Builder $query, string $date) => $query->where($column, '>=', WorkspaceTime::utcDayStart($date)))
            ->when($filters['to'] ?? null, fn (Builder $query, string $date) => $query->where($column, '<', WorkspaceTime::utcDayStart($date)->addDay()));
    }
}
