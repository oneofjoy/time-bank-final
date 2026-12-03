@props(['transactions', 'bookLinks' => false, 'filtered' => false])
@if ($transactions && $transactions->isNotEmpty())
    <x-workspace.table label="Time Credit transactions">
        <thead>
            <tr><th scope="col">Activity</th><th scope="col">Available change</th><th scope="col">Reserved change</th></tr>
        </thead>
        <tbody>
            @foreach ($transactions as $transaction)
                <tr>
                    <th scope="row">
                        {{ $transaction->type->label() }}
                        <x-workspace.booking-time :at="$transaction->created_at" format="d M Y · H:i T" />
                        @if ($bookLinks && $transaction->booking && auth()->user()->can('view', $transaction->booking))
                            <a class="ws-text-link ws-ledger-reference" href="{{ route('workspace.bookings.show', $transaction->booking) }}">
                                {{ $transaction->booking->skill_title }} · #{{ $transaction->booking_id }}
                            </a>
                        @endif
                    </th>
                    <td>{{ \App\Support\TimeCredits::change($transaction->available_delta_minutes) }}</td>
                    <td>{{ \App\Support\TimeCredits::change($transaction->reserved_delta_minutes) }}</td>
                </tr>
            @endforeach
        </tbody>
    </x-workspace.table>
@else
    <x-workspace.empty-state icon="receipt" :title="$filtered ? 'No matching transactions' : 'No transactions yet'"
        :description="$filtered ? 'Choose another transaction type or reset the filter.' : 'Time Credit activity will appear here when your balance changes.'" />
@endif
