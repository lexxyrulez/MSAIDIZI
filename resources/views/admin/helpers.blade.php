@extends('layouts.app')

@section('title', __('Check letters'))

@section('content')
    <x-heading :title="'📄 '.__('Check letters')" :back="route('admin.index')" :backText="__('Admin')" />

    <nav class="pills filter-bar">
        @foreach (\App\Models\Helper::STATUSES as $key => $label)
            <a class="pill {{ $status === $key ? 'active' : '' }}" href="{{ route('admin.helpers.index', ['status' => $key]) }}">{{ __($label) }} ({{ $counts[$key] ?? 0 }})</a>
        @endforeach
    </nav>

    @if ($status === 'pending')
        <p class="muted small">{{ __('Open the letter. Approve only if it is from a real street or village government, has a stamp, and its name and place match the profile.') }}</p>
    @endif

    @forelse ($helpers as $helper)
        <article class="card admin-helper">
            <div class="admin-helper-head">
                @if ($helper->photo)
                    <img class="admin-helper-photo" src="{{ route('helpers.photo', $helper) }}" alt="">
                @else
                    <span class="admin-helper-photo no-photo">👩🏾</span>
                @endif
                <div class="row-text">
                    <strong>{{ $helper->user->name }} · {{ __(':age years', ['age' => $helper->age()]) }}</strong>
                    <small>{{ $helper->user->phone }} · {{ $helper->area }}, {{ $helper->region }} · {{ $helper->updated_at->format('d/m/Y H:i') }}</small>
                    <small>{{ implode(' · ', $helper->skillNames()) }}</small>
                </div>
            </div>
            @if ($helper->letter_note)
                <p class="muted small">{{ __('Reason given:') }} {{ $helper->letter_note }}</p>
            @endif
            <div class="unit-actions">
                <a class="button button-quiet button-small" href="{{ route('helpers.letter', $helper) }}" target="_blank">📎 {{ __('Open the letter') }}</a>
                <a class="button button-quiet button-small" href="{{ route('helpers.show', $helper) }}" target="_blank">👁️ {{ __('Profile') }}</a>
                @unless ($helper->letter_status === 'approved')
                    <form method="post" action="{{ route('admin.helpers.approve', $helper) }}">@csrf @method('PATCH')<button class="button button-primary button-small" type="submit">✅ {{ __('Approve') }}</button></form>
                @endunless
            </div>
            @unless ($helper->letter_status === 'rejected')
                <form class="form-inline" method="post" action="{{ route('admin.helpers.reject', $helper) }}">
                    @csrf
                    @method('PATCH')
                    <input type="text" name="letter_note" maxlength="300" required placeholder="{{ __('Reason, e.g. the letter has no stamp') }}" aria-label="{{ __('Reason for refusing') }}">
                    <button class="button button-danger button-small" type="submit">{{ __('Refuse') }}</button>
                </form>
            @endunless
        </article>
    @empty
        <x-empty icon="🎉">{{ __('Nothing here.') }}</x-empty>
    @endforelse
    {{ $helpers->links() }}
@endsection
