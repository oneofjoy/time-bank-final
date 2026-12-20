@extends('layouts.workspace', ['title' => 'Time Wallet'])

@section('content')
    <x-workspace.page-header title="Time Wallet" description="See your Time Credit balances and transaction history.">
        <x-slot:actions>
            <x-workspace.button variant="secondary" data-js-only data-dialog-open="workspace-credit-info" aria-haspopup="dialog" aria-controls="workspace-credit-info">
                <x-workspace.icon name="info" /> About Time Credits
            </x-workspace.button>
        </x-slot:actions>
    </x-workspace.page-header>
    @unless ($wallet)
        <p class="ws-note">A Time Wallet is unavailable for this account.</p>
    @endunless
    <div class="ws-stats-grid">
        <x-workspace.stat label="Available Time Credits" :value="\App\Support\TimeCredits::format($wallet?->available_minutes)"
            icon="wallet" tone="warm" :detail="$wallet ? \App\Support\TimeCredits::duration($wallet->available_minutes).' available to spend' : null" />
        <x-workspace.stat label="Reserved Time Credits" :value="\App\Support\TimeCredits::format($wallet?->reserved_minutes)"
            icon="clock" :detail="$wallet ? \App\Support\TimeCredits::duration($wallet->reserved_minutes).' held for bookings' : null" />
        <x-workspace.stat label="Total earned" :value="\App\Support\TimeCredits::format($wallet ? $earned : null)"
            icon="teaching" :detail="$wallet ? \App\Support\TimeCredits::duration($earned).' from completed teaching sessions' : null" />
        <x-workspace.stat label="Total spent" :value="\App\Support\TimeCredits::format($wallet ? $spent : null)"
            icon="book" :detail="$wallet ? \App\Support\TimeCredits::duration($spent).' on completed learning sessions' : null" />
    </div>
    <x-workspace.card title="Transaction history" description="Times are shown in WIB.">
        <x-workspace.form-errors />
        <form method="get" action="{{ route('workspace.wallet') }}" class="ws-action-row ws-status-filters">
            <x-workspace.select id="wallet-type" name="type" label="Transaction type">
                <option value="">All types</option>
                @foreach (\App\Enums\CreditMovement::cases() as $movement)
                    <option value="{{ $movement->value }}" @selected($type === $movement->value)>{{ $movement->label() }}</option>
                @endforeach
            </x-workspace.select>
            <div class="ws-action-row ws-wallet-filter-actions">
                <x-workspace.button type="submit">Apply filter</x-workspace.button>
                <x-workspace.button variant="secondary" :href="route('workspace.wallet')">Reset</x-workspace.button>
            </div>
        </form>
        <x-workspace.transactions :transactions="$transactions" :filtered="filled($type)" book-links />
        @if ($transactions?->hasPages())
            <div class="ws-pagination">{{ $transactions->links() }}</div>
        @endif
    </x-workspace.card>
    <x-workspace.modal id="workspace-credit-info" title="About Time Credits">
        <p>One hour of teaching earns 1 Time Credit. The booked duration is held and the learner’s review pays for whole minutes spent, up to the booked duration. Any unused minutes return to the learner.</p>
        <p>Booking reserves credits. They transfer when the learner confirms completion or return to the learner after an eligible cancellation.</p>
        <p>Earned credits count completed teaching sessions. Starter credits and refunds appear separately in your history.</p>
        <x-workspace.button variant="secondary" data-dialog-close>Got it</x-workspace.button>
    </x-workspace.modal>
@endsection
