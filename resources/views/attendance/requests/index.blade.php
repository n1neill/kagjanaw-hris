<x-app-layout :title="__('DTR Requests')">
    <x-slot name="header">{{ __('DTR Requests') }}</x-slot>

    <x-card :title="$status ? $status->label() : __('All requests')" :description="__('Employees\' requests to correct their DTR, e.g. a punch missed while on an errand. Approving one corrects the DTR with the employee\'s reason.')">
        <form method="GET" action="{{ route('attendance.requests.index') }}" class="mb-6 flex flex-wrap items-end gap-3">
            <div>
                <x-input-label for="status" :value="__('Status')" />
                <x-select-input id="status" name="status" class="mt-1" :options="['all' => __('All statuses'), ...$statuses]" :selected="$status?->value ?? 'all'" />
            </div>
            <div>
                <x-input-label for="department" :value="__('Office')" />
                <x-select-input id="department" name="department" class="mt-1" :options="$departments" :selected="$filters['department'] ?? null" :placeholder="__('All offices')" />
            </div>
            <x-secondary-button type="submit">{{ __('Filter') }}</x-secondary-button>
        </form>

        @include('attendance.requests.partials.table', ['showEmployee' => true, 'empty' => __('No requests match these filters.')])
    </x-card>
</x-app-layout>
