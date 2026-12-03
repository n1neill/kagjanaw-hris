<x-app-layout :title="__('Travel Monitoring')">
    <x-slot name="header">{{ __('Travel Monitoring') }}</x-slot>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-stat-card :label="__('On travel today')" :value="number_format($onTravelCount)" icon="map-pin" :href="route('travel.index', ['status' => 'on-travel'])" />
        <x-stat-card :label="__('Scheduled')" :value="number_format($scheduledCount)" icon="calendar" :href="route('travel.index', ['status' => 'scheduled'])" />
        <x-stat-card :label="__('Returned, liquidation not submitted')" :value="number_format($pendingLiquidationCount)" icon="document" :alert="$pendingLiquidationCount > 0" />
    </div>

    <x-card :title="__('Travel records')" :description="__('Status follows the travel dates: scheduled before departure, on travel until the return date, then returned.')">
        <x-slot name="actions">
            <x-button-link :href="route('travel.create')">
                <x-icon name="plus" class="size-4" />
                {{ __('New Travel') }}
            </x-button-link>
        </x-slot>

        <form method="GET" action="{{ route('travel.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
            <div class="w-full sm:w-40">
                <x-input-label for="filter-status" :value="__('Status')" />
                <x-select-input id="filter-status" name="status" class="mt-1" :options="$statuses" :selected="$selectedStatus" />
            </div>
            <div class="w-full sm:w-40">
                <x-input-label for="filter-month" :value="__('Departure month')" />
                <x-select-input id="filter-month" name="month" class="mt-1" :options="$months" :selected="$selectedMonth" />
            </div>
            <div class="w-full sm:w-32">
                <x-input-label for="filter-year" :value="__('Year')" />
                <x-select-input id="filter-year" name="year" class="mt-1" :options="$years" :selected="$selectedYear" />
            </div>
            <x-secondary-button type="submit">{{ __('Apply') }}</x-secondary-button>
            @if ($selectedStatus !== 'all' || $selectedMonth !== 'all' || $selectedYear !== 'all')
                <x-button-link :href="route('travel.index')" variant="secondary">{{ __('Clear') }}</x-button-link>
            @endif
        </form>

        <x-data-table :empty="__('No travel records match these filters.')">
            <thead>
                <tr>
                    <th>{{ __('Record ID') }}</th>
                    <th>{{ __('TO No.') }}</th>
                    <th>{{ __('Employee') }}</th>
                    <th>{{ __('Position') }}</th>
                    <th>{{ __('Destination') }}</th>
                    <th>{{ __('Purpose') }}</th>
                    <th>{{ __('Departure') }}</th>
                    <th>{{ __('Return') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Remarks') }}</th>
                    <th>{{ __('Liquidation') }}</th>
                    <th data-orderable="false"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($records as $record)
                    @php($status = $record->status())
                    <tr>
                        <td class="font-mono text-xs" data-order="{{ $record->id }}">{{ str_pad((string) $record->id, 5, '0', STR_PAD_LEFT) }}</td>
                        <td class="whitespace-nowrap">{{ $record->travel_order_number ?? '—' }}</td>
                        <td class="font-medium text-ink" data-order="{{ $record->employee->sortable_name }}">{{ $record->employee->sortable_name }}</td>
                        <td>{{ $record->position }}</td>
                        <td>{{ $record->destination }}</td>
                        <td class="max-w-xs">{{ $record->purpose }}</td>
                        <td class="whitespace-nowrap" data-order="{{ $record->departure_date->toDateString() }}">{{ $record->departure_date->format('M j, Y') }}</td>
                        <td class="whitespace-nowrap" data-order="{{ $record->return_date->toDateString() }}">{{ $record->return_date->format('M j, Y') }}</td>
                        <td><x-badge :color="$status->color()">{{ $status->label() }}</x-badge></td>
                        <td>{{ $record->remarks }}</td>
                        <td class="whitespace-nowrap">
                            @if ($record->liquidation_submitted)
                                {{ __('Yes') }}@if ($record->liquidation_submitted_on), {{ $record->liquidation_submitted_on->format('M j, Y') }}@endif
                            @else
                                {{ __('No') }}
                            @endif
                        </td>
                        <td class="text-right">
                            <div class="flex items-center justify-end gap-3">
                                <x-action-icon icon="pencil" :label="__('Edit')" href="{{ route('travel.edit', $record) }}" />
                                <form method="POST" action="{{ route('travel.destroy', $record) }}" data-confirm="{{ __('Delete this travel record? This cannot be undone.') }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-action-icon icon="trash" :label="__('Delete')" tone="danger" />
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-data-table>
    </x-card>
</x-app-layout>
