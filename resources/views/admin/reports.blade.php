@extends('layouts.app')

@section('title', __('Reports'))

@section('content')
    <x-heading :title="'🚩 '.__('Reports')" :back="route('admin.index')" :backText="__('Admin')" />

    @forelse ($reports as $report)
        <article class="card">
            <p><strong>{{ __(\App\Models\Report::REASONS[$report->reason] ?? $report->reason) }}</strong> <span class="muted small">· {{ $report->updated_at->format('d/m/Y H:i') }}</span></p>
            @if ($report->details)
                <p class="pre-line">{{ $report->details }}</p>
            @endif
            <dl class="details-list">
                <dt>{{ __('Reported by') }}</dt><dd>{{ $report->user->name }} · {{ $report->user->phone }} ({{ $report->user->isHelper() ? __('Helper') : __('Household') }})</dd>
                <dt>{{ __('About') }}</dt><dd>{{ $report->reported->name }} · {{ $report->reported->phone }} ({{ $report->reported->isHelper() ? __('Helper') : __('Household') }})</dd>
            </dl>
            <div class="unit-actions">
                <a class="button button-quiet button-small" href="{{ route('admin.index', ['q' => $report->reported->phone]) }}">{{ __('Find the account to block it') }}</a>
                <x-delete :action="route('admin.reports.dismiss', $report)" :confirm="__('Remove this report?')" :label="__('Remove report')" />
            </div>
        </article>
    @empty
        <x-empty icon="🎉">{{ __('No reports.') }}</x-empty>
    @endforelse
    {{ $reports->links() }}
@endsection
