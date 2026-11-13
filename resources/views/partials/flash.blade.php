@if (session('status'))
    <x-alert tone="success" class="mb-6">{{ session('status') }}</x-alert>
@endif
@if (session('warning'))
    <x-alert tone="warning" class="mb-6">{{ session('warning') }}</x-alert>
@endif
@if ($errors->any())
    <x-alert tone="danger" class="mb-6" role="alert">
        @if ($errors->count() === 1)
            {{ $errors->first() }}
        @else
            <p class="font-bold">Periksa lagi isian berikut:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
    </x-alert>
@endif
