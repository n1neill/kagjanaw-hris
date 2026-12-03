<x-app-layout :title="__('My Travels')">
    <x-slot name="header">{{ __('My Travels') }}</x-slot>

    <x-card :title="__('Official travel')" :description="__('Your travels as recorded by the HR Office. Contact the HR Office if something is missing or wrong.')">
        <x-data-table :empty="__('No travel recorded for you yet.')">
            <thead>
                <tr>
                    <th>{{ __('TO No.') }}</th>
                    <th>{{ __('Destination') }}</th>
                    <th>{{ __('Purpose') }}</th>
                    <th>{{ __('Departure') }}</th>
                    <th>{{ __('Return') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Liquidation') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($records as $record)
                    @php($status = $record->status())
                    <tr>
                        <td class="whitespace-nowrap">{{ $record->travel_order_number ?? '—' }}</td>
                        <td class="font-medium text-ink">{{ $record->destination }}</td>
                        <td class="max-w-xs">{{ $record->purpose }}</td>
                        <td class="whitespace-nowrap" data-order="{{ $record->departure_date->toDateString() }}">{{ $record->departure_date->format('M j, Y') }}</td>
                        <td class="whitespace-nowrap" data-order="{{ $record->return_date->toDateString() }}">{{ $record->return_date->format('M j, Y') }}</td>
                        <td><x-badge :color="$status->color()">{{ $status->label() }}</x-badge></td>
                        <td class="whitespace-nowrap">{{ $record->liquidation_submitted ? __('Submitted') : __('Not submitted') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </x-data-table>
    </x-card>
</x-app-layout>
