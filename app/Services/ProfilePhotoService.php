<?php

namespace App\Services;

use App\Models\User;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Stores and removes account profile photos on the private disk. Every upload
 * is redrawn as a square JPEG, which also drops camera data such as the GPS
 * location (RA 10173).
 */
class ProfilePhotoService
{
    private const FOLDER = 'profile-photos';

    /**
     * Width and height of a stored photo, in pixels.
     */
    private const SIZE = 512;

    /**
     * Enough memory to decode the largest photo the upload rules accept.
     */
    private const MEMORY_LIMIT = '384M';

    public function replace(User $user, UploadedFile $file): void
    {
        $path = self::FOLDER.'/'.Str::random(40).'.jpg';

        if (! Storage::disk(User::PHOTO_DISK)->put($path, $this->squareJpeg($file))) {
            throw ValidationException::withMessages(['photo' => __('The photo could not be saved. Try again.')]);
        }

        $previousPath = $user->profile_photo_path;

        try {
            $user->forceFill(['profile_photo_path' => $path])->save();
        } catch (Throwable $exception) {
            Storage::disk(User::PHOTO_DISK)->delete($path);

            throw $exception;
        }

        if ($previousPath !== null) {
            Storage::disk(User::PHOTO_DISK)->delete($previousPath);
        }
    }

    public function remove(User $user): void
    {
        $path = $user->profile_photo_path;

        if ($path === null) {
            return;
        }

        $user->forceFill(['profile_photo_path' => null])->save();

        Storage::disk(User::PHOTO_DISK)->delete($path);
    }

    /**
     * The upload's centre square, upright, resized and encoded as JPEG.
     * Transparent areas become white.
     */
    private function squareJpeg(UploadedFile $file): string
    {
        $this->allowForLargePhotos();

        $source = @imagecreatefromstring((string) $file->getContent());

        if ($source === false) {
            throw ValidationException::withMessages(['photo' => __('The photo could not be read. Try another file.')]);
        }

        $side = min(imagesx($source), imagesy($source));
        $square = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagefill($square, 0, 0, imagecolorallocate($square, 255, 255, 255));
        imagecopyresampled(
            $square, $source,
            0, 0,
            intdiv(imagesx($source) - $side, 2), intdiv(imagesy($source) - $side, 2),
            self::SIZE, self::SIZE,
            $side, $side,
        );

        // Rotating after the crop gives the same picture and needs far less memory.
        $square = $this->upright($square, $file);

        ob_start();
        imagejpeg($square, null, 85);

        return (string) ob_get_clean();
    }

    /**
     * Apply the camera's orientation tag, which is lost when the photo is redrawn.
     */
    private function upright(GdImage $image, UploadedFile $file): GdImage
    {
        if ($file->getMimeType() !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1);

        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        if ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        // imagerotate() turns anticlockwise.
        $angle = match ($orientation) {
            3 => 180,
            6, 7 => 270,
            5, 8 => 90,
            default => 0,
        };

        return $angle === 0 ? $image : imagerotate($image, $angle, 0);
    }

    private function allowForLargePhotos(): void
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        if ($limit !== -1 && $limit < ini_parse_quantity(self::MEMORY_LIMIT)) {
            ini_set('memory_limit', self::MEMORY_LIMIT);
        }
    }
}
