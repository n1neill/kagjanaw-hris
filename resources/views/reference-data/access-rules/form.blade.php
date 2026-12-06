<x-app-layout :title="__('New Access Role')">
    <x-slot name="header">{{ __('New Access Role') }}</x-slot>

    <x-card class="max-w-2xl">
        <form method="POST" action="{{ route('reference-data.access-rules.store') }}" class="space-y-5">
            @csrf

            <div>
                <x-input-label for="permission" :value="__('Permission')" />
                <x-select-input id="permission" name="permission" class="mt-1" :options="$permissions" :selected="old('permission')" :placeholder="__('Select a permission')" required />
                <x-input-error :messages="$errors->get('permission')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="position_id" :value="__('Position')" />
                <x-select-input id="position_id" name="position_id" class="mt-1" :options="$positions" :selected="old('position_id')" :placeholder="__('Select a position')" required />
                <x-input-error :messages="$errors->get('position_id')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="department_id" :value="__('Department')" />
                <x-select-input id="department_id" name="department_id" class="mt-1" :options="$departments" :selected="old('department_id')" :placeholder="__('Any department')" />
                <p class="mt-1 text-xs text-ink-muted">{{ __('Leave blank to allow the position in every department, or choose one to allow it only there (e.g. an Accountant in the Accounting Office).') }}</p>
                <x-input-error :messages="$errors->get('department_id')" class="mt-2" />
            </div>

            <div class="flex items-center gap-3">
                <x-primary-button>{{ __('Add Access Role') }}</x-primary-button>
                <x-button-link :href="route('reference-data.access-rules.index')" variant="secondary">{{ __('Cancel') }}</x-button-link>
            </div>
        </form>
    </x-card>
</x-app-layout>
