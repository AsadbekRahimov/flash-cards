@php
    use App\Domain\Broadcasts\Enums\BroadcastStatus;
    use App\Filament\Resources\Support\AdminDates;
    use App\Filament\Resources\Support\AdminLabels;
    use Carbon\CarbonImmutable;

    $broadcast = $this->broadcast();
    $totals = $this->totals();
    $reason = $this->stopReason();
    $snapshot = is_array($broadcast->totals);
    $kinds = [
        'learners' => ['title' => 'learners', 'forbidden' => 'forbidden_learners', 'chosen' => $broadcast->to_learners],
        'groups' => ['title' => 'groups', 'forbidden' => 'forbidden_groups', 'chosen' => $broadcast->to_groups],
    ];
@endphp

<x-filament-panels::page>
    {{--
        The panel has no theme build of its own: Tailwind utility classes in our templates produce no CSS. These few rules are
        prefixed `bc-`, use `currentColor` and translucent greys (they follow the dark theme) and need no build.
    --}}
    @once
        <style>
            .bc-head { display: grid; grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr)); gap: 1rem 1.5rem; margin: 0; }
            .bc-head > div { display: flex; flex-direction: column; gap: 0.25rem; min-width: 0; }
            .bc-head dt { font-size: 0.8125rem; opacity: 0.65; }
            .bc-head dd { margin: 0; font-size: 1.125rem; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
            .bc-note { margin-top: 0.75rem; font-size: 0.8125rem; opacity: 0.7; }
        </style>
    @endonce

    {{-- The page refreshes itself (every 10 s) only while the announcement is going out. --}}
    <div @if ($this->refreshing()) wire:poll.10s @endif style="display: flex; flex-direction: column; gap: 1.5rem;">
        <x-filament::section>
            <x-slot name="heading">{{ __('admin.broadcasts.view.head') }}</x-slot>
            <dl class="bc-head">
                <div><dt>{{ __('admin.broadcasts.view.status') }}</dt><dd>{{ AdminLabels::value('broadcasts.status', $broadcast->status->value) }}</dd></div>
                <div><dt>{{ __('admin.broadcasts.view.kind') }}</dt><dd>{{ AdminLabels::value('broadcasts.kind', $broadcast->kind->value) }}</dd></div>
                <div><dt>{{ __('admin.broadcasts.view.launched_at') }}</dt><dd>{{ $broadcast->launched_at !== null ? AdminDates::dateTime(CarbonImmutable::instance($broadcast->launched_at)) : '—' }}</dd></div>
                <div><dt>{{ __('admin.broadcasts.view.finished_at') }}</dt><dd>{{ $broadcast->finished_at !== null ? AdminDates::dateTime(CarbonImmutable::instance($broadcast->finished_at)) : '—' }}</dd></div>
                @if ($broadcast->isForward() && $broadcast->source_url !== null)
                    {{-- The link is stored as typed (`t.me/x/1` would be a relative URL): the href is the absolute form. --}}
                    @php
                        $sourceHref = $broadcast->sourceHref();
                    @endphp
                    <div><dt>{{ __('admin.broadcasts.view.source') }}</dt><dd>
                        @if ($sourceHref !== null)
                            <a href="{{ $sourceHref }}" target="_blank" rel="noopener noreferrer nofollow">{{ $broadcast->source_url }}</a>
                        @else
                            {{ $broadcast->source_url }}
                        @endif
                    </dd></div>
                @endif
                @if ($reason !== null)
                    <div><dt>{{ __('admin.broadcasts.view.reason') }}</dt><dd>{{ $reason }}</dd></div>
                @endif
            </dl>
            <p class="bc-note">
                @if ($snapshot)
                    {{ __('admin.broadcasts.view.snapshot', ['at' => $totals['at'] !== '' ? AdminDates::dateTime(CarbonImmutable::parse($totals['at'])) : '—']) }}
                @else
                    {{ __('admin.broadcasts.view.live') }}
                @endif
                @if ($broadcast->status === BroadcastStatus::Sending && $broadcast->recipient_count === null)
                    {{ __('admin.broadcasts.view.filling') }}
                @endif
            </p>
        </x-filament::section>

        @foreach ($kinds as $key => $kind)
            @php
                $part = $totals[$key];
                $statuses = $part['statuses'];
            @endphp
            <x-filament::section>
                <x-slot name="heading">{{ __('admin.broadcasts.view.'.$kind['title']) }}</x-slot>
                @if (! $kind['chosen'] && $part['recipients'] === 0)
                    <p class="bc-note">{{ __('admin.broadcasts.view.not_chosen') }}</p>
                @else
                    <dl class="bc-head">
                        <div><dt>{{ __('admin.broadcasts.view.recipients') }}</dt><dd>{{ $part['recipients'] }}</dd></div>
                        <div><dt>{{ __('admin.broadcasts.view.sent') }}</dt><dd>{{ $statuses['sent'] ?? 0 }}</dd></div>
                        <div><dt>{{ __('admin.broadcasts.view.skipped') }}</dt><dd>{{ $statuses['skipped'] ?? 0 }}</dd></div>
                        <div><dt>{{ __('admin.broadcasts.view.'.$kind['forbidden']) }}</dt><dd>{{ $statuses['forbidden'] ?? 0 }}</dd></div>
                        <div><dt>{{ __('admin.broadcasts.view.failed') }}</dt><dd>{{ $statuses['failed'] ?? 0 }}</dd></div>
                        <div><dt>{{ __('admin.broadcasts.view.unknown') }}</dt><dd>{{ $statuses['unknown'] ?? 0 }}</dd></div>
                        <div><dt>{{ __('admin.broadcasts.view.pending') }}</dt><dd>{{ ($statuses['pending'] ?? 0) + ($statuses['sending'] ?? 0) }}</dd></div>
                    </dl>
                @endif
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>
