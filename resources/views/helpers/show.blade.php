@extends('layouts.app')

@section('title', $helper->firstName().', '.__(':age years', ['age' => $helper->age()]))

@section('content')
    <x-heading :title="$helper->firstName().', '.__(':age years', ['age' => $helper->age()])" :back="route('home')" :backText="__('All helpers')" />

    @if ($isOwner && ! $helper->isListed())
        <div class="notice notice-info">{{ __('Households cannot see your profile yet. This is how it will look.') }}</div>
    @endif

    <div class="listing-layout">
        <article class="card">
            <div class="helper-gallery">
                @foreach (array_keys(\App\Models\Helper::PHOTOS) as $slot)
                    @if ($helper->hasPhoto($slot))
                        <a href="{{ route('helpers.photo', [$helper, $slot]) }}" target="_blank"><img src="{{ route('helpers.photo', [$helper, $slot]) }}" alt="{{ $helper->firstName() }} {{ $loop->iteration }}" @if (! $loop->first) loading="lazy" @endif></a>
                    @endif
                @endforeach
            </div>
            @if ($helper->letter_status === 'approved')
                <p class="good-news">✅ {{ __('Checked on :date: her local government letter, a call to her street leader and a call to her family.', ['date' => $helper->checked_at?->format('d/m/Y')]) }}</p>
            @endif
            <dl class="details-list">
                <dt>{{ __('Age') }}</dt><dd>{{ __(':age years', ['age' => $helper->age()]) }}</dd>
                <dt>{{ __('Lives in') }}</dt><dd>{{ $helper->area }}, {{ $helper->region }}</dd>
                <dt>{{ __('Living') }}</dt><dd>{{ __(\App\Models\Helper::STAY[$helper->stay]) }}</dd>
                <dt>{{ __('Experience') }}</dt><dd>{{ $helper->experience > 0 ? __(':years years of experience', ['years' => $helper->experience]) : __('New to the work') }}</dd>
                @if ($helper->education)
                    <dt>{{ __('School') }}</dt><dd>{{ __(\App\Models\Helper::EDUCATION[$helper->education]) }}</dd>
                @endif
                <dt>{{ __('Pay she asks') }}</dt><dd>{{ $helper->salary ? 'TSh '.number_format($helper->salary).' '.__('per month') : __('To agree together') }}</dd>
            </dl>
            <h2 class="section-title">{{ __('Work she can do') }}</h2>
            <ul class="feature-list">
                @foreach ($helper->skillNames() as $skill)
                    <li>✔️ {{ $skill }}</li>
                @endforeach
            </ul>
            @if ($helper->about)
                <h2>{{ __('About her') }}</h2>
                <p class="pre-line">{{ $helper->about }}</p>
            @endif
        </article>

        <aside class="card contact-card" id="contact">
            <h2>📞 {{ __('Contact her') }}</h2>
            @guest
                <p>{{ __('Register or sign in as a household to see her number.') }}</p>
                <a class="button button-primary button-wide" href="{{ route('register') }}">{{ __('Register as a household') }}</a>
                <a class="button button-quiet button-wide" href="{{ route('login') }}">{{ __('Sign in') }}</a>
            @else
                @if ($opened)
                    <p class="price-big">{{ $helper->user->phone }}</p>
                    <p class="muted small">{{ $helper->user->name }}</p>
                    <div class="contact-actions">
                        <a class="button button-primary" href="tel:{{ $helper->user->phone }}">📞 {{ __('Call') }}</a>
                        <a class="button button-whatsapp" href="{{ \App\Models\User::whatsappLink($helper->user->phone, __('Hello :name, I saw your profile on Msaidizi. Are you still looking for work?', ['name' => $helper->firstName()])) }}" target="_blank" rel="noopener">💬 WhatsApp</a>
                        <a class="button button-quiet" href="sms:{{ $helper->user->phone }}">✉️ SMS</a>
                    </div>
                @elseif (auth()->user()->isEmployer())
                    <form method="post" action="{{ route('helpers.contact', $helper) }}">
                        @csrf
                        <button class="button button-primary button-wide" type="submit">📞 {{ __('Show her number') }}</button>
                    </form>
                    <p class="muted small">{{ __('She will see that your account opened her number.') }}</p>
                @elseif ($isOwner)
                    <p class="muted">{{ __('Households see your number here after they press the button.') }}</p>
                @else
                    <p class="muted">{{ __('Only household accounts can see the numbers of helpers.') }}</p>
                @endif
            @endguest
            @include('partials.safety')

            @auth
                @if (auth()->user()->isEmployer() && ! $isOwner)
                    @if ($reported)
                        <p class="muted small">🚩 {{ __('You reported this helper. The admin will look into it.') }}</p>
                    @else
                        <details class="report-box">
                            <summary>🚩 {{ __('Report this helper') }}</summary>
                            @include('partials.report-form', ['reported' => $helper->user])
                        </details>
                    @endif
                @endif
            @endauth
        </aside>
    </div>
@endsection
