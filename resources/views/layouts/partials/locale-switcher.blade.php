@php
    $currentLocale = app()->getLocale();
@endphp

<div class="flex items-center gap-1 text-sm" role="group" aria-label="{{ __('Language') }}">
    @foreach (['en' => 'EN', 'pl' => 'PL'] as $locale => $label)
        <form method="POST" action="{{ route('locale.update') }}" class="inline">
            @csrf
            <input type="hidden" name="locale" value="{{ $locale }}">
            <button
                type="submit"
                class="px-1.5 py-0.5 rounded transition {{ $currentLocale === $locale ? 'font-semibold text-gray-800' : 'text-gray-500 hover:text-gray-700' }}"
                @if ($currentLocale === $locale) aria-current="true" @endif
            >
                {{ $label }}
            </button>
        </form>
        @if (! $loop->last)
            <span class="text-gray-300" aria-hidden="true">|</span>
        @endif
    @endforeach
</div>
