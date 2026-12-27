@extends('layouts.app')

@section('title', __('Check helpers'))

@section('content')
    <x-heading :title="'📄 '.__('Check helpers')" :back="route('admin.index')" :backText="__('Admin')" />

    <nav class="pills filter-bar">
        @foreach (\App\Models\Helper::STATUSES as $key => $label)
            <a class="pill {{ $status === $key ? 'active' : '' }}" href="{{ route('admin.helpers.index', ['status' => $key]) }}">{{ __($label) }} ({{ $counts[$key] ?? 0 }})</a>
        @endforeach
    </nav>

    @if ($status === 'pending')
        <ol class="check-steps muted small">
            <li>{{ __('Open the letter: it must have a stamp, and its name and place must match the profile.') }}</li>
            <li>{{ __('Call the leader: ask if they know her, where she lives and if they wrote the letter.') }}</li>
            <li>{{ __('Call the parent or guardian: ask her full name, age and home village. The answers must match.') }}</li>
            <li>{{ __('Compare her three photos with the person described. Approve only when everything matches.') }}</li>
        </ol>
    @endif

    @forelse ($helpers as $helper)
        <article class="card admin-helper">
            <div class="admin-helper-head">
                <div class="row-text">
                    <strong>{{ $helper->user->name }} · {{ __(':age years', ['age' => $helper->age()]) }} ({{ $helper->birth_year }})</strong>
                    <small><a class="text-link" href="tel:{{ $helper->user->phone }}">{{ $helper->user->phone }}</a> · {{ $helper->area }}, {{ $helper->region }} · {{ $helper->updated_at->format('d/m/Y H:i') }}</small>
                    <small>{{ implode(' · ', $helper->skillNames()) }}</small>
                </div>
            </div>

            <div class="admin-photos">
                @foreach (\App\Models\Helper::PHOTOS as $slot => $label)
                    @if ($helper->hasPhoto($slot))
                        <a href="{{ route('helpers.photo', [$helper, $slot]) }}" target="_blank" title="{{ __($label) }}"><img src="{{ route('helpers.photo', [$helper, $slot]) }}" alt="{{ __($label) }}" loading="lazy"></a>
                    @endif
                @endforeach
            </div>

            <dl class="details-list check-people">
                <dt>🏛️ {{ __(\App\Models\Helper::LEADER_TITLES[$helper->leader_title] ?? $helper->leader_title) }}</dt>
                <dd>{{ $helper->leader_name }} · <a class="text-link" href="tel:{{ $helper->leader_phone }}">📞 {{ $helper->leader_phone }}</a></dd>
                <dt>👪 {{ __(\App\Models\Helper::RELATIONS[$helper->parent_relation] ?? $helper->parent_relation) }}</dt>
                <dd>{{ $helper->parent_name }} · <a class="text-link" href="tel:{{ $helper->parent_phone }}">📞 {{ $helper->parent_phone }}</a></dd>
            </dl>
            @if ($shared[$helper->parent_phone] ?? false)
                <div class="notice notice-error small">⚠️ {{ __('This parent number is also used :count more times on Msaidizi. It may be an agent, not family. Ask carefully.', ['count' => $shared[$helper->parent_phone]]) }}</div>
            @endif

            @if ($helper->letter_note)
                <p class="muted small">{{ __('Reason given:') }} {{ $helper->letter_note }}</p>
            @endif
            @if ($helper->check_note)
                <p class="muted small">📝 {{ $helper->check_note }}</p>
            @endif
            @if ($helper->checker)
                <p class="muted small">{{ __('Checked by :name on :date', ['name' => $helper->checker->name, 'date' => $helper->checked_at?->format('d/m/Y H:i')]) }}</p>
            @endif

            <div class="unit-actions">
                <a class="button button-quiet button-small" href="{{ route('helpers.letter', $helper) }}" target="_blank">📎 {{ __('Open the letter') }}</a>
                <a class="button button-quiet button-small" href="{{ route('helpers.show', $helper) }}" target="_blank">👁️ {{ __('Profile') }}</a>
            </div>

            @unless ($helper->letter_status === 'approved')
                <form class="form-stack check-form" method="post" action="{{ route('admin.helpers.approve', $helper) }}">
                    @csrf
                    @method('PATCH')
                    <label class="check"><input type="checkbox" name="letter_ok" value="1" required> {{ __('The letter is real, stamped and matches her') }}</label>
                    <label class="check"><input type="checkbox" name="leader_called" value="1" required> {{ __('I called the leader and they confirmed her') }}</label>
                    <label class="check"><input type="checkbox" name="parent_called" value="1" required> {{ __('I called the parent or guardian and they confirmed her') }}</label>
                    <textarea name="check_note" rows="2" maxlength="1000" placeholder="{{ __('Notes from the calls (only admins see them)') }}" aria-label="{{ __('Notes from the calls') }}">{{ $helper->check_note }}</textarea>
                    <button class="button button-primary button-small" type="submit">✅ {{ __('Approve') }}</button>
                </form>
            @endunless
            @unless ($helper->letter_status === 'rejected')
                <form class="form-inline" method="post" action="{{ route('admin.helpers.reject', $helper) }}">
                    @csrf
                    @method('PATCH')
                    <input type="text" name="letter_note" maxlength="300" required placeholder="{{ __('Reason, e.g. the leader does not know her') }}" aria-label="{{ __('Reason for refusing') }}">
                    <button class="button button-danger button-small" type="submit">{{ __('Refuse') }}</button>
                </form>
            @endunless
        </article>
    @empty
        <x-empty icon="🎉">{{ __('Nothing here.') }}</x-empty>
    @endforelse
    {{ $helpers->links() }}
@endsection
