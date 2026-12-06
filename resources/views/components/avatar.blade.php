@props(['user' => null, 'initials'])

@if ($user?->profilePhotoUrl())
    <img src="{{ $user->profilePhotoUrl() }}" alt="" {{ $attributes->merge(['class' => 'shrink-0 rounded-full object-cover']) }}>
@else
    <span {{ $attributes->merge(['class' => 'flex shrink-0 items-center justify-center rounded-full bg-brand-100 font-semibold text-brand-800 dark:bg-brand-500/15 dark:text-brand-300']) }} aria-hidden="true">{{ $initials }}</span>
@endif
