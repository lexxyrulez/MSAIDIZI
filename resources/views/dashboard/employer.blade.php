@extends('layouts.app')

@section('title', __('Helpers I contacted'))

@section('content')
    <x-heading :title="'📞 '.__('Helpers I contacted')">
        <a class="button button-primary button-small" href="{{ route('home') }}">🔎 {{ __('Find a helper') }}</a>
    </x-heading>

    @if ($contacts->isEmpty())
        <x-empty icon="📭">{{ __('You have not opened any helper\'s number yet.') }}</x-empty>
    @else
        <section class="card">
            @foreach ($contacts as $contact)
                @php($helper = $contact->helper)
                <div class="list-row wrap">
                    <span class="row-text">
                        <strong>{{ $helper->user->name }}</strong>
                        <small>{{ $helper->user->phone }} · {{ $helper->area }}, {{ $helper->region }} · {{ $contact->created_at->format('d/m/Y') }}</small>
                    </span>
                    @unless ($helper->isListed())
                        <span class="badge badge-yellow">{{ __('Not looking now') }}</span>
                    @endunless
                    <a class="button button-quiet button-small" href="tel:{{ $helper->user->phone }}">📞 {{ __('Call') }}</a>
                    <a class="button button-whatsapp button-small" href="{{ \App\Models\User::whatsappLink($helper->user->phone) }}" target="_blank" rel="noopener">💬 WhatsApp</a>
                    @if ($helper->isListed())
                        <a class="text-link" href="{{ route('helpers.show', $helper) }}">{{ __('Profile') }}</a>
                    @endif
                </div>
            @endforeach
        </section>
        {{ $contacts->links() }}
    @endif
    @include('partials.safety')
@endsection
