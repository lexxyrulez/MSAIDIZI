<a class="listing-card" href="{{ route('helpers.show', $helper) }}">
    <span class="listing-photo">
        @if ($helper->hasPhoto('face'))
            <img src="{{ route('helpers.photo', [$helper, 'face']) }}" alt="" loading="lazy">
        @else
            <span class="no-photo">👩🏾</span>
        @endif
        <span class="listing-type">✅ {{ __('Letter checked') }}</span>
    </span>
    <span class="listing-body">
        <span class="listing-title">{{ $helper->firstName() }}, {{ __(':age years', ['age' => $helper->age()]) }}</span>
        <span class="listing-place">📍 {{ $helper->area }}, {{ $helper->region }}</span>
        <span class="listing-meta">
            <span>🛏️ {{ __(\App\Models\Helper::STAY[$helper->stay]) }}</span>
            <span>⭐ {{ $helper->experience > 0 ? __(':years years of experience', ['years' => $helper->experience]) : __('New to the work') }}</span>
        </span>
        <span class="listing-meta">{{ implode(' · ', array_slice($helper->skillNames(), 0, 3)) }}</span>
        @if ($helper->salary)
            <span class="listing-price">@tsh($helper->salary) <small>{{ __('per month') }}</small></span>
        @endif
    </span>
</a>
