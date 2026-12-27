<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('layouts.head')
    <title>@yield('title', __(config('site.tagline'))) · {{ config('site.name') }}</title>
    <meta name="description" content="@yield('description', __(config('site.description')))">
    @yield('meta')
</head>
@php($nav = auth()->check() ? config('site.nav.'.(auth()->user()->isHelper() ? 'helper' : 'employer')) : [])
<body class="{{ auth()->check() ? 'with-tabs' : 'public' }}">
    <header class="topbar">
        <a class="brand" href="{{ auth()->user()?->isHelper() ? route('dashboard') : route('home') }}"><img src="{{ asset('icon.svg') }}" alt="" width="34" height="34"><span>{{ config('site.name') }}</span></a>
        @auth
            <nav class="main-nav" aria-label="{{ __('Main menu') }}">
                @foreach ($nav as [$route, $pattern, $emoji, $label])
                    <a class="{{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route($route) }}">{{ __($label) }}</a>
                @endforeach
                @if (auth()->user()->is_admin)
                    <a class="{{ request()->routeIs('admin.*') ? 'active' : '' }}" href="{{ route('admin.index') }}">{{ __('Admin') }}</a>
                @endif
            </nav>
        @endauth
        <div class="top-actions">
            @include('partials.language')
            @auth
                <a class="avatar" href="{{ route('account.edit') }}" title="{{ __('My account') }}">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</a>
            @else
                <a class="button button-primary button-small" href="{{ route('login') }}">{{ __('Sign in') }}</a>
            @endauth
        </div>
    </header>

    @if (session('status'))
        <div class="toast" role="status">{{ session('status') }}</div>
    @endif

    <main class="page @yield('main-class')">
        @if ($errors->any())
            <div class="notice notice-error" role="alert">
                <strong>{{ __('Please check:') }}</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>

    @auth
        <nav class="tabbar" aria-label="{{ __('Quick menu') }}">
            @foreach ($nav as [$route, $pattern, $emoji, $label])
                <a class="{{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route($route) }}"><span>{{ $emoji }}</span>{{ __($label) }}</a>
            @endforeach
            @if (auth()->user()->is_admin)
                <a class="{{ request()->routeIs('admin.*') ? 'active' : '' }}" href="{{ route('admin.index') }}"><span>🛡️</span>{{ __('Admin') }}</a>
            @endif
        </nav>
    @else
        <footer class="footer"><p>{{ config('site.name') }} · {{ __(config('site.tagline')) }}</p></footer>
    @endauth
</body>
</html>
