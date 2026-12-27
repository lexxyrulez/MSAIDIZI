@extends('layouts.app')

@section('title', __('My profile'))

@section('content')
    <x-heading :title="'🏠 '.__('My profile')">
        <a class="button button-quiet button-small" href="{{ route('helpers.show', $helper) }}">👁️ {{ __('See my profile') }}</a>
        <a class="button button-primary button-small" href="{{ route('profile.edit') }}">✏️ {{ __('Edit') }}</a>
    </x-heading>

    @if ($helper->letter_status === 'pending')
        <div class="notice notice-info">⏳ {{ __('Your letter is waiting for checking. Households will see you after the admin checks it.') }}</div>
    @elseif ($helper->letter_status === 'rejected')
        <div class="notice notice-error">
            <strong>{{ __('Your letter was refused.') }}</strong> {{ $helper->letter_note }}
            <br><a class="text-link" href="{{ route('profile.edit') }}">{{ __('Upload a new letter') }}</a>
        </div>
    @elseif ($helper->available)
        <p class="good-news">✅ {{ __('Your letter is checked. Households can see you and call you.') }}</p>
    @else
        <div class="notice notice-info">🙈 {{ __('Your profile is hidden. Households cannot see you.') }}</div>
    @endif

    <div class="stat-grid">
        <x-stat :label="__('Profile views')">{{ number_format($helper->views) }}</x-stat>
        <x-stat :label="__('Numbers opened')">{{ number_format($contacts->count()) }}</x-stat>
    </div>

    @if ($helper->letter_status === 'approved')
        <form class="card switch-card" method="post" action="{{ route('profile.available') }}">
            @csrf
            @method('PATCH')
            @if ($helper->available)
                <p>{{ __('Got a job? Hide your profile so households stop calling.') }}</p>
                <button class="button button-quiet" type="submit">🙈 {{ __('I found a job, hide me') }}</button>
            @else
                <p>{{ __('Looking for work again?') }}</p>
                <button class="button button-primary" type="submit">👋 {{ __('Show me to households again') }}</button>
            @endif
        </form>
    @endif

    <section class="card">
        <h2>📞 {{ __('Households who opened your number') }}</h2>
        @forelse ($contacts as $contact)
            <div class="list-row wrap">
                <span class="row-text"><strong>{{ $contact->user->name }}</strong><small>{{ $contact->user->phone }} · {{ $contact->created_at->format('d/m/Y H:i') }}</small></span>
                <a class="button button-quiet button-small" href="tel:{{ $contact->user->phone }}">📞 {{ __('Call') }}</a>
                <details class="report-box">
                    <summary>🚩 {{ __('Report') }}</summary>
                    @include('partials.report-form', ['reported' => $contact->user])
                </details>
            </div>
        @empty
            <x-empty icon="📭">{{ __('No household has opened your number yet.') }}</x-empty>
        @endforelse
        @include('partials.helper-safety')
    </section>
@endsection
