@extends('layouts.app')

@section('title', __('Admin'))

@section('content')
    <x-heading :title="'🛡️ '.__('Admin')" />
    <div class="stat-grid">
        @foreach ($totals as $label => $total)
            <x-stat :label="__($label)">{{ number_format($total) }}</x-stat>
        @endforeach
    </div>
    @includeIf('admin.extra')
    @if (session('new_password'))
        <div class="notice notice-info">{{ __('New password for :name (:phone):', session('new_password')) }} <strong>{{ session('new_password')['password'] }}</strong><br><small>{{ __('Give it to them now. It is shown only once.') }}</small></div>
    @endif
    <form class="filter-bar" method="get"><input class="search-inline" type="search" name="q" value="{{ $search }}" placeholder="{{ __('Search name or phone') }}"></form>
    <section class="card">
        @foreach ($people as $person)
            <div class="list-row wrap">
                <span class="row-text"><strong>{{ $person->name }} {{ $person->is_super ? '👑' : ($person->is_admin ? '🛡️' : '') }}</strong><span class="badge {{ $person->isHelper() ? 'badge-green' : 'badge-yellow' }}">{{ $person->isHelper() ? __('Helper') : __('Household') }}</span><small>{{ $person->phone }}{{ $person->organisation ? ' · '.$person->organisation : '' }} · {{ $person->created_at->format('d/m/Y') }}</small></span>
                @if ($person->suspended_at)
                    <span class="badge badge-red">{{ __('Blocked') }}</span>
                @endif
                @if (auth()->user()->is_super && ! $person->is_super && $person->isEmployer())
                    <form method="post" action="{{ route('admin.users.admin', $person) }}" data-confirm="{{ $person->is_admin ? __('Remove :name as admin?', ['name' => $person->name]) : __('Let :name check helpers and see their letters and family numbers?', ['name' => $person->name]) }}">@csrf @method('PATCH')<button class="button button-quiet button-small" type="submit">{{ $person->is_admin ? __('Remove admin') : __('Make admin') }}</button></form>
                @endif
                @unless ($person->is_super || ($person->is_admin && ! auth()->user()->is_super))
                    <form method="post" action="{{ route('admin.users.password', $person) }}" data-confirm="{{ __('Give :name a new password?', ['name' => $person->name]) }}">@csrf @method('PATCH')<button class="button button-quiet button-small" type="submit">{{ __('New password') }}</button></form>
                    <form method="post" action="{{ route('admin.users.suspend', $person) }}" data-confirm="{{ $person->suspended_at ? __('Open this account again?') : __('Block :name?', ['name' => $person->name]) }}">@csrf @method('PATCH')<button class="button button-danger button-small" type="submit">{{ $person->suspended_at ? __('Unblock') : __('Block') }}</button></form>
                @endunless
            </div>
        @endforeach
    </section>
    {{ $people->links() }}
@endsection
