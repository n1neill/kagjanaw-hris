<x-app-layout :title="__('Edit Loyalty Award')">
    <x-slot name="header">{{ __('Edit Loyalty Award') }}</x-slot>

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('loyalty-awards.update', $award) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-input-label :value="__('Employee')" />
                    <p class="mt-2 text-sm font-medium text-ink">{{ $award->employee->sortable_name }}</p>
                    <p class="text-xs text-ink-muted">{{ $award->position }}</p>
                </div>
                <div>
                    <x-input-label :value="__('Award year')" />
                    <p class="mt-2 text-sm text-ink">{{ $award->award_year }}</p>
                </div>
                <div>
                    <x-input-label :value="__('Years of service')" />
                    <p class="mt-2 text-sm text-ink">{{ $award->milestone_years }}</p>
                </div>

                <div>
                    <x-input-label for="amount" :value="__('Cash award (₱)')" />
                    <x-text-input id="amount" name="amount" type="number" min="0" step="0.01" class="mt-1" :value="old('amount', $award->amount)" required autofocus />
                    <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="awarded_on" :value="__('Date given (optional)')" />
                    <x-text-input id="awarded_on" name="awarded_on" type="date" class="mt-1" :value="old('awarded_on', $award->awarded_on?->toDateString())" />
                    <x-input-error :messages="$errors->get('awarded_on')" class="mt-2" />
                </div>

                <div class="sm:col-span-2">
                    <x-input-label for="remarks" :value="__('Remarks (optional)')" />
                    <x-text-input id="remarks" name="remarks" class="mt-1" :value="old('remarks', $award->remarks)" maxlength="255" />
                    <x-input-error :messages="$errors->get('remarks')" class="mt-2" />
                </div>
            </div>

            <div class="flex items-center gap-3">
                <x-primary-button>{{ __('Save Changes') }}</x-primary-button>
                <x-button-link :href="route('loyalty-awards.index', ['year' => $award->award_year])" variant="secondary">{{ __('Cancel') }}</x-button-link>
            </div>
        </form>
    </x-card>
</x-app-layout>
