@php($isNew = ! $record->exists)

<x-app-layout :title="$isNew ? __('New Travel') : __('Edit Travel')">
    <x-slot name="header">{{ $isNew ? __('New Travel') : __('Edit Travel') }}</x-slot>

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ $isNew ? route('travel.store') : route('travel.update', $record) }}" class="space-y-5"
            x-data="{
                employees: @js($employees),
                employeeId: @js((string) old('employee_id', $record->employee_id ?? '')),
                liquidated: @js((bool) old('liquidation_submitted', $record->liquidation_submitted)),
                get position() { return this.employees[this.employeeId]?.position ?? '' },
            }">
            @csrf
            @unless ($isNew)
                @method('PUT')
            @endunless

            <div class="grid gap-5 sm:grid-cols-2">
                @unless ($isNew)
                    <div>
                        <x-input-label :value="__('Record ID')" />
                        <p class="mt-2 font-mono text-sm text-ink">{{ str_pad((string) $record->id, 5, '0', STR_PAD_LEFT) }}</p>
                    </div>
                    <div>
                        <x-input-label :value="__('Status')" />
                        <p class="mt-2"><x-badge :color="$record->status()->color()">{{ $record->status()->label() }}</x-badge></p>
                    </div>
                @endunless

                <div class="sm:col-span-2">
                    <x-input-label for="employee_id" :value="__('Employee')" />
                    <select id="employee_id" name="employee_id" x-model="employeeId" required @if ($isNew) autofocus @endif
                        class="mt-1 block w-full rounded-lg border-line-strong bg-surface text-sm text-ink shadow-xs focus:border-brand-500 focus:ring-brand-500">
                        <option value="">{{ __('Select employee') }}</option>
                        @foreach ($employees as $id => $employee)
                            <option value="{{ $id }}" @selected((string) old('employee_id', $record->employee_id) === (string) $id)>{{ $employee['name'] }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-ink-muted" x-show="position" x-cloak>
                        {{ __('Position') }}: <span x-text="position"></span>
                        @unless ($isNew)
                            <span class="block">{{ __('Recorded on this travel') }}: {{ $record->position }}</span>
                        @endunless
                    </p>
                    <x-input-error :messages="$errors->get('employee_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="travel_order_number" :value="__('Travel order no. (optional)')" />
                    <x-text-input id="travel_order_number" name="travel_order_number" class="mt-1" :value="old('travel_order_number', $record->travel_order_number)" maxlength="50" />
                    <x-input-error :messages="$errors->get('travel_order_number')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="destination" :value="__('Destination')" />
                    <x-text-input id="destination" name="destination" class="mt-1" placeholder="Surigao City" :value="old('destination', $record->destination)" required maxlength="255" />
                    <x-input-error :messages="$errors->get('destination')" class="mt-2" />
                </div>

                <div class="sm:col-span-2">
                    <x-input-label for="purpose" :value="__('Purpose of travel')" />
                    <x-textarea-input id="purpose" name="purpose" class="mt-1" required maxlength="1000">{{ old('purpose', $record->purpose) }}</x-textarea-input>
                    <x-input-error :messages="$errors->get('purpose')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="departure_date" :value="__('Date of departure')" />
                    <x-text-input id="departure_date" name="departure_date" type="date" class="mt-1" :value="old('departure_date', $record->departure_date?->toDateString())" required />
                    <x-input-error :messages="$errors->get('departure_date')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="return_date" :value="__('Date of return')" />
                    <x-text-input id="return_date" name="return_date" type="date" class="mt-1" :value="old('return_date', $record->return_date?->toDateString())" required />
                    <x-input-error :messages="$errors->get('return_date')" class="mt-2" />
                </div>

                <div class="sm:col-span-2">
                    <x-input-label for="remarks" :value="__('Remarks (optional)')" />
                    <x-text-input id="remarks" name="remarks" class="mt-1" :value="old('remarks', $record->remarks)" maxlength="255" />
                    <x-input-error :messages="$errors->get('remarks')" class="mt-2" />
                </div>

                <div>
                    <input type="hidden" name="liquidation_submitted" value="0">
                    <x-checkbox name="liquidation_submitted" value="1" x-model="liquidated" :checked="old('liquidation_submitted', $record->liquidation_submitted)" :label="__('Liquidation submitted')" />
                    <x-input-error :messages="$errors->get('liquidation_submitted')" class="mt-2" />
                </div>
                <div x-show="liquidated" x-cloak>
                    <x-input-label for="liquidation_submitted_on" :value="__('Date submitted (optional)')" />
                    <x-text-input id="liquidation_submitted_on" name="liquidation_submitted_on" type="date" class="mt-1" :value="old('liquidation_submitted_on', $record->liquidation_submitted_on?->toDateString())" />
                    <x-input-error :messages="$errors->get('liquidation_submitted_on')" class="mt-2" />
                </div>

                <div class="sm:col-span-2">
                    <input type="hidden" name="is_cancelled" value="0">
                    <x-checkbox name="is_cancelled" value="1" :checked="old('is_cancelled', $record->is_cancelled)" :label="__('This travel was cancelled')" />
                    <x-input-error :messages="$errors->get('is_cancelled')" class="mt-2" />
                </div>
            </div>

            <div class="flex items-center gap-3">
                <x-primary-button>{{ $isNew ? __('Save Travel') : __('Save Changes') }}</x-primary-button>
                <x-button-link :href="route('travel.index')" variant="secondary">{{ __('Cancel') }}</x-button-link>
            </div>
        </form>
    </x-card>
</x-app-layout>
