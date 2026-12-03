@extends('layouts.admin', ['title' => 'Storage'])

@section('content')
    <x-workspace.page-header title="Storage" description="Scan application-managed material and image files and compare them with database references." />
    <x-workspace.card title="Managed file audit">
        <p class="ws-note ws-admin-storage-note">This report covers the files managed by TimeBank. Each group scans up to 5,000 files and references.</p>
        <x-workspace.table label="Application-managed storage" class="ws-admin-table">
            <thead><tr>
                <th scope="col">Group</th><th scope="col">Files</th><th scope="col">On disk</th><th scope="col">Metadata</th>
                <th scope="col">Missing</th><th scope="col">Invalid paths</th><th scope="col">Size mismatch</th><th scope="col">Orphaned</th>
            </tr></thead>
            <tbody>
                @foreach ($report as $label => $group)
                    <tr>
                        <th scope="row">{{ $label }} @if ($group['partial']) <x-workspace.badge>Partial</x-workspace.badge>@endif</th>
                        <td>{{ $group['files'] }}</td><td>{{ number_format($group['bytes']) }} B</td>
                        <td>{{ $group['metadata'] === null ? '—' : number_format($group['metadata']).' B' }}</td>
                        <td>{{ $group['partial'] ? '—' : $group['missing'] }}</td><td>{{ $group['invalid'] }}</td>
                        <td>{{ $group['metadata'] === null ? '—' : $group['different'] }}</td><td>{{ $group['orphaned'] ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </x-workspace.table>
    </x-workspace.card>
@endsection
