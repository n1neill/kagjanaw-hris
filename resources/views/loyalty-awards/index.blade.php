@use('App\Services\Payroll\Money')

<x-app-layout :title="__('Loyalty Awards')">
    <x-slot name="header">{{ __('Loyalty Awards') }}</x-slot>

    <form method="GET" action="{{ route('loyalty-awards.index') }}" class="mb-6 flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-32">
            <x-input-label for="filter-year" :value="__('Award year')" />
            <x-select-input id="filter-year" name="year" class="mt-1" :options="$years" :selected="$year" />
        </div>
        <x-secondary-button type="submit">{{ __('Show') }}</x-secondary-button>
    </form>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-stat-card :label="__('Qualifiers not yet awarded')" :value="number_format($qualifiers->count())" icon="users" :alert="$qualifiers->isNotEmpty()" />
        <x-stat-card :label="__('Awardees in :year', ['year' => $year])" :value="number_format($awards->count())" icon="trophy" />
        <x-stat-card :label="__('Total cash award')" :value="'₱'.$totalAmount" icon="banknotes" />
    </div>

    <x-card class="mb-6" :title="__('Qualifiers for :year', ['year' => $year])" :description="__('Employees in active service who complete 10 years of continuous service in the LGU in :year, or another 5 years after that (CSC MC No. 6, s. 2002). Service is counted from the date hired. Job Order, Contract of Service and elective officials are not covered. Leave out anyone with more than 50 days of leave without pay in the period or whose service was not satisfactory.', ['year' => $year])">
        @if ($qualifiers->isEmpty())
            <x-empty-state :title="__('No qualifiers')" :description="__('No employee reaches a loyalty award milestone in :year, or every qualifier has already been awarded.', ['year' => $year])" />
        @else
            <form method="POST" action="{{ route('loyalty-awards.store') }}" x-data="{ toggleAll(checked) { $root.querySelectorAll('[data-awardee]').forEach((box) => box.checked = checked) } }">
                @csrf
                <input type="hidden" name="award_year" value="{{ $year }}">

                <x-input-error :messages="$errors->get('awardees')" class="mb-3" />
                <x-input-error :messages="collect($errors->get('awardees.*'))->flatten()->unique()->all()" class="mb-3" />

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-line bg-surface-muted/50 text-left text-xs font-semibold uppercase tracking-wide text-ink-muted">
                                <th class="px-3 py-2.5">
                                    <input type="checkbox" x-on:change="toggleAll($event.target.checked)" aria-label="{{ __('Select all') }}" class="size-4 rounded border-line-strong bg-surface text-brand-700 focus:ring-brand-500">
                                </th>
                                <th class="px-3 py-2.5">{{ __('Employee') }}</th>
                                <th class="px-3 py-2.5">{{ __('Position') }}</th>
                                <th class="px-3 py-2.5">{{ __('Office') }}</th>
                                <th class="px-3 py-2.5">{{ __('Employment type') }}</th>
                                <th class="px-3 py-2.5">{{ __('Date hired') }}</th>
                                <th class="px-3 py-2.5 text-right">{{ __('Years of service') }}</th>
                                <th class="px-3 py-2.5">{{ __('Cash award (₱)') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($qualifiers as $qualifier)
                                @php($employee = $qualifier['employee'])
                                <tr class="border-b border-line transition-colors hover:bg-surface-muted/60">
                                    <td class="px-3 py-2.5">
                                        <input type="checkbox" id="awardee-{{ $employee->id }}" name="awardees[{{ $employee->id }}][selected]" value="1" data-awardee @checked(old("awardees.{$employee->id}.selected"))
                                            class="size-4 rounded border-line-strong bg-surface text-brand-700 focus:ring-brand-500">
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <label for="awardee-{{ $employee->id }}" class="block font-medium text-ink">{{ $employee->sortable_name }}</label>
                                        <span class="block font-mono text-xs text-ink-muted">{{ $employee->employee_number }}</span>
                                    </td>
                                    <td class="px-3 py-2.5">{{ $employee->position?->title }}</td>
                                    <td class="px-3 py-2.5">{{ $employee->department->name }}</td>
                                    <td class="px-3 py-2.5">{{ $employee->employmentType->name }}</td>
                                    <td class="whitespace-nowrap px-3 py-2.5">{{ $employee->date_hired->format('M j, Y') }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $qualifier['milestone'] }}</td>
                                    <td class="px-3 py-2.5">
                                        <x-text-input type="number" name="awardees[{{ $employee->id }}][amount]" class="w-32 text-right" min="0" step="0.01"
                                            :value="old('awardees.'.$employee->id.'.amount', $qualifier['amount'])" :aria-label="__('Cash award of :name', ['name' => $employee->sortable_name])" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex flex-wrap items-end gap-3">
                    <div class="w-full sm:w-48">
                        <x-input-label for="awarded_on" :value="__('Date given (optional)')" />
                        <x-text-input id="awarded_on" name="awarded_on" type="date" class="mt-1" :value="old('awarded_on')" />
                        <x-input-error :messages="$errors->get('awarded_on')" class="mt-2" />
                    </div>
                    <x-primary-button>{{ __('Save Selected as Awardees') }}</x-primary-button>
                </div>
            </form>
        @endif
    </x-card>

    <x-card :title="__('Awardees for :year', ['year' => $year])">
        @if ($awards->isNotEmpty())
            <x-slot name="actions">
                <x-export-links route="loyalty-awards.export" :parameters="['year' => $year]" />
            </x-slot>
        @endif

        <x-data-table :empty="__('No loyalty awards saved for this year.')">
            <thead>
                <tr>
                    <th>{{ __('Employee') }}</th>
                    <th>{{ __('Position') }}</th>
                    <th>{{ __('Office') }}</th>
                    <th>{{ __('Date hired') }}</th>
                    <th>{{ __('Years of service') }}</th>
                    <th>{{ __('Cash award') }}</th>
                    <th>{{ __('Date given') }}</th>
                    <th>{{ __('Remarks') }}</th>
                    <th data-orderable="false"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($awards as $award)
                    <tr>
                        <td class="font-medium text-ink" data-order="{{ $award->employee->sortable_name }}">{{ $award->employee->sortable_name }}</td>
                        <td>{{ $award->position }}</td>
                        <td>{{ $award->employee->department->name }}</td>
                        <td class="whitespace-nowrap" data-order="{{ $award->employee->date_hired->toDateString() }}">{{ $award->employee->date_hired->format('M j, Y') }}</td>
                        <td class="tabular-nums">{{ $award->milestone_years }}</td>
                        <td class="whitespace-nowrap tabular-nums" data-order="{{ $award->amount }}">₱{{ Money::format($award->amount) }}</td>
                        <td class="whitespace-nowrap" data-order="{{ $award->awarded_on?->toDateString() }}">{{ $award->awarded_on?->format('M j, Y') ?? '—' }}</td>
                        <td>{{ $award->remarks }}</td>
                        <td class="text-right">
                            <div class="flex items-center justify-end gap-3">
                                <x-action-icon icon="pencil" :label="__('Edit')" href="{{ route('loyalty-awards.edit', $award) }}" />
                                <form method="POST" action="{{ route('loyalty-awards.destroy', $award) }}" data-confirm="{{ __('Delete this loyalty award? The employee will be listed as a qualifier again.') }}">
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
