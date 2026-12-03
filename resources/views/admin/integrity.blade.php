@extends('layouts.admin', ['title' => 'Integrity audit', 'parent' => ['Credit transactions', 'admin.credits.index']])

@section('content')
    <x-workspace.page-header title="Integrity audit" description="Compare wallet balances, ledger movements, bookings, sessions, and material relationships." />
    <x-workspace.card title="Audit results">
        <x-workspace.table label="Database integrity checks" class="ws-admin-table">
            <thead><tr><th scope="col">Check</th><th scope="col">Affected records</th><th scope="col">Example ID</th></tr></thead>
            <tbody>
                @foreach ($findings as $label => $finding)
                    <tr><th scope="row">{{ $label }}</th><td>{{ $finding['count'] }}</td><td>{{ $finding['example'] ?? '—' }}</td></tr>
                @endforeach
            </tbody>
        </x-workspace.table>
    </x-workspace.card>
@endsection
