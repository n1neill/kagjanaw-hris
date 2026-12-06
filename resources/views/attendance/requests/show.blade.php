@use('App\Enums\DtrRequestStatus')

@php
    $status = $dtrRequest->status;
    $punchLabels = ['am_in' => __('Morning in'), 'am_out' => __('Morning out'), 'pm_in' => __('Afternoon in'), 'pm_out' => __('Afternoon out')];
@endphp

<x-app-layout :title="__('DTR Request')">
    <x-slot name="header">{{ __('DTR Correction Request') }}</x-slot>

    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-red-200 dark:border-red-500/30 bg-red-50 dark:bg-red-500/10 px-4 py-3 text-sm text-red-800 dark:text-red-200">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-card :title="$dtrRequest->work_date->format('l, F j, Y')" :description="$isOwn ? __('Your request') : $employee->full_name.' · '.$employee->position?->title.' · '.$employee->department?->name">
                <x-slot name="actions">
                    <x-badge :color="$status->badgeColor()">{{ $status->label() }}</x-badge>
                    @if ($can['viewDtr'])
                        <x-action-icon icon="calendar" :label="__('View DTR')" href="{{ $isOwn ? route('attendance.my', ['month' => $dtrRequest->work_date->format('Y-m')]) : route('attendance.dtr.show', [$employee, 'month' => $dtrRequest->work_date->format('Y-m')]) }}" />
                    @endif
                </x-slot>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-line text-left text-xs font-semibold uppercase tracking-wide text-ink-muted">
                                <th class="py-2 pr-3"><span class="sr-only">{{ __('Punch') }}</span></th>
                                @foreach ($punchLabels as $label)
                                    <th class="px-2 py-2 text-center">{{ $label }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @if ($status === DtrRequestStatus::Pending)
                                <tr class="border-b border-line">
                                    <th scope="row" class="py-2 pr-3 text-left font-medium text-ink-muted">{{ __('On the DTR now') }}</th>
                                    @foreach ($punchLabels as $field => $label)
                                        <td class="px-2 py-2 text-center font-mono">{{ $currentPunches[$field] ?? '—' }}</td>
                                    @endforeach
                                </tr>
                            @endif
                            <tr>
                                <th scope="row" class="py-2 pr-3 text-left font-medium text-ink">{{ __('Requested') }}</th>
                                @foreach ($punchLabels as $field => $label)
                                    <td @class([
                                        'px-2 py-2 text-center font-mono',
                                        'font-semibold text-brand-800 dark:text-brand-300' => $status === DtrRequestStatus::Pending && $requestedPunches[$field] !== $currentPunches[$field],
                                    ])>{{ $requestedPunches[$field] ?? '—' }}</td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>

                <dl class="mt-6 grid gap-4 sm:grid-cols-3">
                    <x-detail :label="__('Filed')">{{ $dtrRequest->created_at->format('M j, Y g:i A') }}</x-detail>
                    <x-detail :label="__('Reason')" class="sm:col-span-3">{{ $dtrRequest->reason }}</x-detail>
                    @if ($dtrRequest->hasAttachment())
                        <x-detail :label="__('Proof')" class="sm:col-span-3">
                            <a href="{{ route('attendance.requests.attachment', $dtrRequest) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-medium text-brand-700 dark:text-brand-400 hover:text-brand-900 dark:hover:text-brand-300">
                                <x-icon name="document" class="size-4" />
                                {{ $dtrRequest->attachment_name }}
                            </a>
                        </x-detail>
                    @endif
                </dl>
            </x-card>

            <x-card :title="__('Progress')">
                <ol class="space-y-4 text-sm">
                    <li class="flex gap-3">
                        <x-icon name="check" class="size-5 shrink-0 text-green-600 dark:text-green-400" />
                        <div>
                            <p class="font-medium text-ink">{{ __('Filed') }}</p>
                            <p class="text-ink-muted">{{ $dtrRequest->filer?->name ?? $employee->full_name }} · {{ $dtrRequest->created_at->format('M j, Y g:i A') }}</p>
                        </div>
                    </li>

                    <li class="flex gap-3">
                        @if ($dtrRequest->decided_at)
                            <x-icon name="check" class="size-5 shrink-0 {{ $status === DtrRequestStatus::Approved ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}" />
                        @elseif ($dtrRequest->cancelled_at)
                            <x-icon name="x" class="size-5 shrink-0 text-ink-muted" />
                        @else
                            <x-icon name="clock" class="size-5 shrink-0 text-ink-subtle" />
                        @endif
                        <div>
                            <p class="font-medium text-ink">{{ __('Review by HR') }}</p>
                            @if ($dtrRequest->decided_at)
                                <p class="text-ink-muted">
                                    {{ $status === DtrRequestStatus::Approved ? __('Approved') : __('Rejected') }}
                                    {{ __('by :name', ['name' => $dtrRequest->decider?->name ?? __('unknown user')]) }} · {{ $dtrRequest->decided_at->format('M j, Y g:i A') }}
                                </p>
                                @if ($dtrRequest->decision_remarks)
                                    <p class="mt-1 text-ink">“{{ $dtrRequest->decision_remarks }}”</p>
                                @endif
                            @elseif ($dtrRequest->cancelled_at)
                                <p class="text-ink-muted">{{ __('Withdrawn by the employee') }} · {{ $dtrRequest->cancelled_at->format('M j, Y g:i A') }}</p>
                            @else
                                <p class="text-ink-muted">{{ __('Waiting') }}</p>
                            @endif
                        </div>
                    </li>
                </ol>
            </x-card>
        </div>

        <div class="space-y-6">
            @if ($can['decide'])
                <x-card :title="__('Review this request')">
                    <form method="POST" action="{{ route('attendance.requests.approve', $dtrRequest) }}" class="space-y-3">
                        @csrf
                        <x-input-label for="approve_remarks" :value="__('Remarks (optional)')" />
                        <x-textarea-input id="approve_remarks" name="remarks" rows="2"></x-textarea-input>
                        <x-primary-button class="w-full">{{ __('Approve') }}</x-primary-button>
                        <p class="text-xs text-ink-muted">{{ __('The requested punches replace the day\'s punches and are recorded as a correction with the employee\'s reason. A validated month must be validated again.') }}</p>
                    </form>
                    <form method="POST" action="{{ route('attendance.requests.reject', $dtrRequest) }}" class="mt-4 space-y-3 border-t border-line pt-4">
                        @csrf
                        <x-input-label for="reject_remarks" :value="__('Reason for rejecting')" />
                        <x-textarea-input id="reject_remarks" name="remarks" rows="2" required></x-textarea-input>
                        <x-danger-button class="w-full">{{ __('Reject') }}</x-danger-button>
                    </form>
                </x-card>
            @endif

            @if ($can['cancel'])
                <x-card :title="__('Withdraw request')">
                    <form method="POST" action="{{ route('attendance.requests.cancel', $dtrRequest) }}" data-confirm="{{ __('Withdraw this request?') }}">
                        @csrf
                        <x-secondary-button type="submit" class="w-full justify-center">{{ __('Withdraw Request') }}</x-secondary-button>
                    </form>
                </x-card>
            @endif

            <x-card :title="__('Punches recorded')" :description="__('Raw logs from the device or CSV import for this day.')">
                @forelse ($rawLogs as $log)
                    <p class="flex items-center justify-between border-b border-line py-1.5 text-sm last:border-0">
                        <span class="font-mono">{{ $log->logged_at->format('H:i:s') }}</span>
                        <span class="text-xs text-ink-muted">{{ $log->source->label() }}</span>
                    </p>
                @empty
                    <p class="text-sm text-ink-muted">{{ __('No punches were recorded on this day.') }}</p>
                @endforelse
            </x-card>
        </div>
    </div>
</x-app-layout>
