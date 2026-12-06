<?php

use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(User::PHOTO_DISK);
});

function userWithPhoto(User $user): User
{
    $user->forceFill(['profile_photo_path' => 'profile-photos/current.jpg'])->save();
    Storage::disk(User::PHOTO_DISK)->put('profile-photos/current.jpg', 'JPEG');

    return $user;
}

it('stores an uploaded photo as a 512 pixel square JPEG', function () {
    $user = User::factory()->employee()->create();

    $this->actingAs($user)
        ->put(route('profile.photo.update'), ['photo' => UploadedFile::fake()->image('me.png', 800, 600)])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $path = $user->refresh()->profile_photo_path;
    Storage::disk(User::PHOTO_DISK)->assertExists($path);
    [$width, $height, $type] = getimagesizefromstring(Storage::disk(User::PHOTO_DISK)->get($path));
    expect([$width, $height, $type])->toBe([512, 512, IMAGETYPE_JPEG]);
});

it('deletes the old file when the photo is replaced', function () {
    $user = userWithPhoto(User::factory()->employee()->create());

    $this->actingAs($user)->put(route('profile.photo.update'), ['photo' => UploadedFile::fake()->image('new.jpg')]);

    Storage::disk(User::PHOTO_DISK)->assertMissing('profile-photos/current.jpg');
    Storage::disk(User::PHOTO_DISK)->assertExists($user->refresh()->profile_photo_path);
});

it('removes the photo and its file', function () {
    $user = userWithPhoto(User::factory()->employee()->create());

    $this->actingAs($user)
        ->delete(route('profile.photo.destroy'))
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->profile_photo_path)->toBeNull();
    Storage::disk(User::PHOTO_DISK)->assertMissing('profile-photos/current.jpg');
});

it('rejects an upload that is not an acceptable photo', function (Closure $file, string $message) {
    $user = User::factory()->employee()->create();

    $this->actingAs($user)
        ->put(route('profile.photo.update'), ['photo' => $file()])
        ->assertSessionHasErrors(['photo' => $message]);

    expect($user->refresh()->profile_photo_path)->toBeNull()
        ->and(Storage::disk(User::PHOTO_DISK)->allFiles())->toBe([]);
})->with([
    'a PDF' => [fn () => UploadedFile::fake()->create('me.pdf', 10, 'application/pdf'), 'Upload a JPG or PNG photo.'],
    'over 2 MB' => [fn () => UploadedFile::fake()->image('me.jpg')->size(2049), 'The photo may not be larger than 2 MB.'],
    'too many pixels' => [fn () => UploadedFile::fake()->image('me.png', 6001, 10), 'The photo may not be wider or taller than 6000 pixels.'],
]);

it('shows the photo to its owner and to HR', function (Closure $viewer) {
    $account = userWithPhoto(Employee::factory()->withAccount()->create()->user);

    $this->actingAs($viewer($account))
        ->get(route('profile-photos.show', $account))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg');
})->with([
    'owner' => [fn (User $account) => $account],
    'HR officer' => [fn () => User::factory()->hrOfficer()->create()],
]);

it('hides the photo from an employee who may not view the record', function () {
    $account = userWithPhoto(Employee::factory()->withAccount()->create()->user);
    $stranger = Employee::factory()->withAccount()->create()->user;

    $this->actingAs($stranger)
        ->get(route('profile-photos.show', $account))
        ->assertNotFound();
});

it('shows the photo in the employee list and in the owner\'s top bar', function () {
    $account = userWithPhoto(Employee::factory()->withAccount()->create()->user);

    $this->actingAs(User::factory()->hrOfficer()->create())
        ->get(route('employees.index'))
        ->assertSee($account->profilePhotoUrl(), false);

    $this->actingAs($account)
        ->get(route('profile.edit'))
        ->assertSee($account->profilePhotoUrl(), false);
});
