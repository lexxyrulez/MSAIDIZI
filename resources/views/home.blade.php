@extends('layouts.app')

@section('title', __('Find a house helper'))

@section('content')
    @guest
        <section class="hero">
            <p class="eyebrow">🇹🇿 {{ __('For homes in Tanzania') }}</p>
            <h1>{{ __('Find a house helper you can trust') }}</h1>
            <p>{{ __('Every helper here uploaded an introduction letter from her street or village government, and the admin checked it before showing her.') }}</p>
            <div class="hero-actions">
                <a class="button button-light" href="{{ route('register') }}">🏡 {{ __('I am looking for a helper') }}</a>
                <a class="button button-ghost" href="{{ route('register', ['role' => 'helper']) }}">🧹 {{ __('I am looking for work') }}</a>
            </div>
        </section>
    @endguest

    <form class="card search-box" method="get" action="{{ route('home') }}">
        <x-pick name="region" :label="__('Region')" :options="array_combine(\App\Models\Helper::REGIONS, \App\Models\Helper::REGIONS)" :value="$filters['region'] ?? null" :empty="__('All regions')" />
        <x-pick name="skill" :label="__('Work')" :options="array_map(fn ($skill) => __($skill), \App\Models\Helper::SKILLS)" :value="$filters['skill'] ?? null" :empty="__('Any work')" />
        <x-pick name="stay" :label="__('Living')" :options="['live_in' => __('Lives at the workplace'), 'day' => __('Comes in the morning, goes home')]" :value="$filters['stay'] ?? null" :empty="__('Either way')" />
        <button class="button button-primary" type="submit">🔎 {{ __('Search') }}</button>
    </form>

    <div class="results-head">
        <h2>{{ __(':count helpers', ['count' => number_format($helpers->total())]) }}</h2>
        @if (array_filter($filters))
            <a class="text-link" href="{{ route('home') }}">{{ __('Clear the search') }}</a>
        @endif
    </div>

    @if ($helpers->isEmpty())
        <x-empty icon="🔎">{{ __('No checked helper matches this search yet. Try another region or kind of work.') }}</x-empty>
    @else
        <div class="listing-grid">
            @foreach ($helpers as $helper)
                @include('partials.helper-card')
            @endforeach
        </div>
        {{ $helpers->links() }}
    @endif

    <section class="card">
        <h2>{{ __('How it works') }}</h2>
        <ol class="steps">
            <li>{{ __('The helper registers and uploads an introduction letter from her street or village government.') }}</li>
            <li>{{ __('The admin checks the letter. Only checked helpers appear here.') }}</li>
            <li>{{ __('The household calls her and agrees on the work, the pay and the day she starts.') }}</li>
            <li>{{ __('The household buys her bus ticket in her name, or she comes on her own. Nobody sends money.') }}</li>
        </ol>
        @include('partials.safety')
    </section>
@endsection
