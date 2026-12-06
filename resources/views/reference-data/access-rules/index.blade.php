<x-app-layout :title="__('Access Roles')">
    <x-slot name="header">{{ __('Access Roles') }}</x-slot>

    <x-card :title="__('Additional access by position')" :description="__('Which positions may be granted each HR permission on top of their role. The System Administrator can request only these for an account, and an HR Officer must approve each request.')">
        <x-slot name="actions">
            <x-button-link :href="route('reference-data.access-rules.create')">
                <x-icon name="plus" class="size-4" />
                {{ __('New Access Role') }}
            </x-button-link>
        </x-slot>

        <x-data-table :empty="__('No access rules yet. Without one, no additional access can be granted.')">
            <thead>
                <tr>
                    <th>{{ __('Permission') }}</th>
                    <th>{{ __('Position') }}</th>
                    <th>{{ __('Department') }}</th>
                    <th data-orderable="false" class="text-right"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rules as $rule)
                    <tr>
                        <td class="font-medium text-ink">{{ __($rule->permission->label()) }}</td>
                        <td>{{ $rule->position->title }}</td>
                        <td>{{ $rule->department?->name ?? __('Any department') }}</td>
                        <td class="text-right">
                            <form method="POST" action="{{ route('reference-data.access-rules.destroy', $rule) }}" data-confirm="{{ __('Remove this access rule? Employees no other rule covers lose this access.') }}">
                                @csrf
                                @method('DELETE')
                                <x-action-icon icon="trash" :label="__('Remove')" tone="danger" />
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-data-table>
    </x-card>
</x-app-layout>
