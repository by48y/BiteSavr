@if (session('success'))
    <x-alert type="success" dismissible class="bs-toast">
        {{ session('success') }}
    </x-alert>
@endif

@if (session('error'))
    <x-alert type="error" dismissible class="bs-toast">
        {{ session('error') }}
    </x-alert>
@endif

@if ($errors->any())
    <x-alert type="error" class="bs-validation-summary">
        <p><strong>Periksa kembali isian berikut:</strong></p>
        <ul>
            @foreach ($errors->messages() as $field => $messages)
                @foreach ($messages as $message)
                    <li data-field-error="{{ $field }}">{{ $message }}</li>
                @endforeach
            @endforeach
        </ul>
    </x-alert>
@endif
