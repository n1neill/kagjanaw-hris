<x-app-layout :title="__('Request DTR Correction')">
    <x-slot name="header">{{ __('Request DTR Correction') }}</x-slot>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-card class="lg:col-span-2" :title="$day->format('l, F j, Y')"
                :description="__('Enter the day\'s punches as they should read, in 24-hour time. Keep the punches that are already right and fill in or fix the rest. Leave a punch blank if there was none. The HR office reviews your request before the DTR is changed.')">
            @if ($errors->has('date'))
                <div role="alert" class="mb-4 rounded-lg border border-red-200 dark:border-red-500/30 bg-red-50 dark:bg-red-500/10 px-4 py-3 text-sm text-red-800 dark:text-red-200">
                    {{ $errors->first('date') }}
                </div>
            @endif

            <form method="POST" action="{{ route('attendance.requests.store', $day->toDateString()) }}" enctype="multipart/form-data" class="space-y-5">
                @csrf

                <div class="grid gap-4 sm:grid-cols-4">
                    @foreach (['am_in' => __('Morning in'), 'am_out' => __('Morning out'), 'pm_in' => __('Afternoon in'), 'pm_out' => __('Afternoon out')] as $field => $label)
                        <div>
                            <x-input-label :for="$field" :value="$label" />
                            <x-text-input :id="$field" :name="$field" type="time" class="mt-1" :value="old($field, $punches[$field])" />
                            <x-input-error :messages="$errors->get($field)" class="mt-2" />
                        </div>
                    @endforeach
                </div>

                <div>
                    <x-input-label for="reason" :value="__('Reason')" />
                    <x-textarea-input id="reason" name="reason" class="mt-1" required placeholder="{{ __('e.g. Delivered documents to the provincial office and came back after 5:00 PM.') }}">{{ old('reason') }}</x-textarea-input>
                    <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="attachment" :value="__('Proof, if any (PDF, JPG or PNG, up to 5 MB)')" />
                    <input id="attachment" name="attachment" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" class="mt-1 block w-full text-sm text-ink file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 dark:file:bg-brand-500/10 dark:file:text-brand-300 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100 dark:hover:file:bg-brand-500/20">
                    <p class="mt-1 text-xs text-ink-muted">{{ __('For example a pass slip, memo or travel order.') }}</p>
                    <x-input-error :messages="$errors->get('attachment')" class="mt-2" />
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <x-primary-button>{{ __('Send Request') }}</x-primary-button>
                    <x-button-link :href="route('attendance.my', ['month' => $day->format('Y-m')])" variant="secondary">{{ __('Cancel') }}</x-button-link>
                </div>
            </form>
        </x-card>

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
</x-app-layout>
