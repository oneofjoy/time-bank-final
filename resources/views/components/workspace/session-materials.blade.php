@props(['booking', 'materials', 'availability'])
<x-workspace.card title="Learning materials" id="learning-materials">
    <x-workspace.form-errors bag="materials" />
    @if (! $booking->learningSession)
        <p class="ws-note">Materials are unavailable because this booking has no session record.</p>
    @elseif ($materials === null)
        <p class="ws-note">Learner access to materials ends when the booking is cancelled.</p>
    @else
        @php
            $canManage = auth()->user()->can('manageMaterials', $booking);
            $canDelete = auth()->user()->can('deleteMaterials', $booking);
        @endphp
        @if ($canManage)
            <x-workspace.material-form id="session-material-upload" :action="route('workspace.materials.store', $booking)" />
        @elseif ($booking->status === \App\Enums\BookingStatus::Completed)
            <p class="ws-note">Completed session materials are read-only.</p>
        @elseif ($canDelete)
            <p class="ws-note">This booking was cancelled. You can download or remove existing files.</p>
        @endif

        @if ($materials->total() === 0)
            <p class="ws-material-empty">No materials have been uploaded for this session.</p>
        @elseif ($materials->isNotEmpty())
            <ul class="ws-slot-list ws-material-list">
                @foreach ($materials as $material)
                    <li>
                        <div class="ws-material-file">
                            <span class="ws-list-icon"><x-workspace.icon name="file" /></span>
                            <div>
                                <strong>{{ $material->original_name }}</strong>
                                <p class="ws-note">
                                    {{ strtoupper($material->extension) }} · {{ $material->readableSize() }} · Uploaded
                                    <x-workspace.booking-time :at="$material->created_at" format="d M Y" />
                                    by {{ $material->uploadedBy->name }}
                                </p>
                                @unless ($availability[$material->id])
                                    <p class="ws-note">File unavailable</p>
                                @endunless
                            </div>
                        </div>
                        <div class="ws-action-row">
                            @if ($availability[$material->id])
                                <x-workspace.button variant="secondary" :href="route('workspace.materials.download', [$booking, $material])"
                                    aria-label="Download {{ $material->original_name }}">Download</x-workspace.button>
                            @endif
                            @if ($canManage)
                                @php($dialogId = 'material-replace-'.$material->id)
                                <x-workspace.button variant="secondary" data-js-only :data-dialog-open="$dialogId" aria-haspopup="dialog"
                                    :aria-controls="$dialogId" aria-label="Replace {{ $material->original_name }}">Replace</x-workspace.button>
                                <x-workspace.modal :id="$dialogId" title="Replace learning material">
                                    <p>Choose a new file to replace {{ $material->original_name }}.</p>
                                    <x-workspace.material-form :id="$dialogId.'-file'" :action="route('workspace.materials.update', [$booking, $material])" replace in-dialog />
                                </x-workspace.modal>
                                <noscript>
                                    <details>
                                        <summary>Replace {{ $material->original_name }}</summary>
                                        <x-workspace.material-form :id="$dialogId.'-fallback'" :action="route('workspace.materials.update', [$booking, $material])" replace />
                                    </details>
                                </noscript>
                            @endif
                            @if ($canDelete)
                                <x-workspace.confirm-booking-action :id="'material-delete-'.$material->id" title="Delete material" method="DELETE" variant="danger"
                                    :action="route('workspace.materials.destroy', [$booking, $material])" :description="'Remove '.$material->original_name.' from this session?'" confirm />
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="ws-material-empty">No materials on this page.</p>
        @endif

        @if ($materials->hasPages())
            <div class="ws-pagination">{{ $materials->links() }}</div>
        @endif
    @endif
</x-workspace.card>
