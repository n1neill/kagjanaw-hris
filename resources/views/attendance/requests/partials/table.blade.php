{{--
    A list of DTR correction requests.
    Expects: $requests, $showEmployee (bool), $empty (string)
--}}
<x-data-table :empty="$empty">
    <thead>
        <tr>
            @if ($showEmployee)
                <th>{{ __('Employee') }}</th>
            @endif
            <th>{{ __('Date') }}</th>
            <th>{{ __('Requested punches') }}</th>
            <th>{{ __('Status') }}</th>
            <th>{{ __('Filed') }}</th>
            <th data-orderable="false" class="text-right"><span class="sr-only">{{ __('Actions') }}</span></th>
        </tr>
    </thead>
    <tbody>
        @foreach ($requests as $dtrRequest)
            <tr>
                @if ($showEmployee)
                    <td>
                        <span class="font-medium text-ink">{{ $dtrRequest->employee->sortable_name }}</span>
                        <span class="block text-xs text-ink-muted">{{ $dtrRequest->employee->department?->name }}</span>
                    </td>
                @endif
                <td data-order="{{ $dtrRequest->work_date->format('Y-m-d') }}" class="whitespace-nowrap">{{ $dtrRequest->work_date->format('D, M j, Y') }}</td>
                <td class="whitespace-nowrap font-mono text-xs">{{ collect($dtrRequest->punchTimes())->map(fn (?string $time): string => $time ?? '—')->implode(' · ') }}</td>
                <td><x-badge :color="$dtrRequest->status->badgeColor()">{{ $dtrRequest->status->label() }}</x-badge></td>
                <td data-order="{{ $dtrRequest->created_at->timestamp }}" class="whitespace-nowrap">{{ $dtrRequest->created_at->format('M j, Y') }}</td>
                <td class="text-right">
                    <x-action-icon icon="eye" :label="__('View')" href="{{ route('attendance.requests.show', $dtrRequest) }}" />
                </td>
            </tr>
        @endforeach
    </tbody>
</x-data-table>
