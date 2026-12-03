@extends('layouts.admin', ['title' => $title])

@section('content')
    <x-workspace.page-header :title="$title">
        @if (isset($primaryAction))
            <x-slot:actions><x-workspace.button :href="$primaryAction[1]">{{ $primaryAction[0] }}</x-workspace.button></x-slot:actions>
        @endif
    </x-workspace.page-header>

    @if (isset($summary))
        <div class="ws-admin-metrics">
            @foreach ($summary as $label => $value)
                <x-workspace.stat :label="$label" :value="$value" icon="wallet" />
            @endforeach
        </div>
    @endif

    <x-workspace.card :title="$title.' records'">
        <x-workspace.form-errors />
        <form method="get" action="{{ route(request()->route()->getName()) }}" class="ws-admin-filters">
            <x-workspace.field id="admin-q" name="q" :label="$searchLabel" type="search" :value="request()->query('q')" maxlength="120" />
            @foreach ($selects ?? [] as $name => [$label, $options])
                <x-workspace.select :id="'admin-'.$name" :name="$name" :label="$label">
                    <option value="">All</option>
                    @foreach ($options as $value => $option)
                        <option value="{{ $value }}" @selected((string) request()->query($name) === (string) $value)>{{ $option }}</option>
                    @endforeach
                </x-workspace.select>
            @endforeach
            @if ($dateFilter ?? false)
                <x-workspace.field id="admin-from" name="from" label="From date" type="date" :value="request()->query('from')" />
                <x-workspace.field id="admin-to" name="to" label="Through date" type="date" :value="request()->query('to')" />
            @endif
            <div class="ws-action-row">
                <x-workspace.button type="submit">Apply filters</x-workspace.button>
                <x-workspace.button variant="secondary" :href="route(request()->route()->getName())">Clear</x-workspace.button>
            </div>
        </form>
        @if ($records->isEmpty())
            <x-workspace.empty-state icon="compass" title="No matching records" description="Clear the filters to see all records." />
        @else
            <x-workspace.table :label="$title" class="ws-admin-table">
                <thead><tr>@foreach ($columns as $column)<th scope="col">{{ $column }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($records as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <td>
                                    @if (is_array($cell))
                                        <a class="ws-text-link" href="{{ $cell[1] }}">{{ $cell[0] }}</a>
                                    @else
                                        {{ $cell ?? '—' }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </x-workspace.table>
        @endif
        <div class="ws-pagination">{{ $records->links() }}</div>
    </x-workspace.card>
@endsection
