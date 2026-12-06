<div class="flex flex-wrap items-start gap-5">
    <x-avatar :user="$user" :initials="mb_strtoupper(mb_substr($user->name, 0, 1))" class="size-24 text-3xl" />

    <div class="min-w-0 flex-1 space-y-3">
        <form method="POST" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            @method('put')

            <div>
                <x-input-label for="photo" :value="__('Choose a photo')" />
                <input id="photo" name="photo" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required aria-describedby="photo-hint" class="mt-1 block w-full text-sm text-ink file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 dark:file:bg-brand-500/10 dark:file:text-brand-300 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100 dark:hover:file:bg-brand-500/20">
                <p id="photo-hint" class="mt-1 text-xs text-ink-muted">{{ __('JPG or PNG, up to 2 MB. It is cropped to a square from the centre.') }}</p>
                <x-input-error class="mt-2" :messages="$errors->get('photo')" />
            </div>

            <x-primary-button>{{ __('Upload Photo') }}</x-primary-button>
        </form>

        @if ($user->profile_photo_path)
            <form method="POST" action="{{ route('profile.photo.destroy') }}">
                @csrf
                @method('delete')

                <x-secondary-button type="submit">{{ __('Remove Photo') }}</x-secondary-button>
            </form>
        @endif
    </div>
</div>
