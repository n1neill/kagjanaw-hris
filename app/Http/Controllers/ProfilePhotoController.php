<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfilePhotoRequest;
use App\Models\User;
use App\Services\ProfilePhotoService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Lets users set their own profile photo. Photos live on the private disk and
 * are only ever streamed through the authorized show action.
 */
class ProfilePhotoController extends Controller
{
    public function show(User $user): StreamedResponse
    {
        Gate::authorize('viewProfilePhoto', $user);

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(User::PHOTO_DISK);

        abort_unless($user->profile_photo_path !== null && $disk->exists($user->profile_photo_path), 404);

        return $disk->response($user->profile_photo_path, 'profile-photo.jpg', [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ], 'inline');
    }

    public function update(ProfilePhotoRequest $request, ProfilePhotoService $photos): RedirectResponse
    {
        $photos->replace($request->user(), $request->file('photo'));

        return redirect()->route('profile.edit')->with('status', __('Your profile photo has been updated.'));
    }

    public function destroy(Request $request, ProfilePhotoService $photos): RedirectResponse
    {
        $photos->remove($request->user());

        return redirect()->route('profile.edit')->with('status', __('Your profile photo has been removed.'));
    }
}
