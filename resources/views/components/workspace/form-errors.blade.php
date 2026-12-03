@props(['bag' => 'default'])
@if ($errors->getBag($bag)->any())
    <div class="ws-form-errors" role="alert" tabindex="-1" data-form-errors>
        <strong>Check the highlighted fields.</strong>
        <ul>
            @foreach ($errors->getBag($bag)->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
