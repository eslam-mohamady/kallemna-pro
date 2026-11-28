<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class MediaService
{
    /**
     * Store an uploaded chat file on the public disk.
     * Returns the stored relative path.
     */
    public function store(UploadedFile $file): string
    {
        return $file->store('chat-media', 'public');
    }

    /**
     * Generate a 300px thumbnail for an image stored on the public disk.
     * Returns the thumbnail path, or null when the file is not an image.
     *
     * NOTE (Part 12): this runs synchronously in the request for teaching
     * purposes; Part 12 moves it to the GenerateThumbnail queue job.
     */
    public function makeThumbnail(string $storedPath): ?string
    {
        $absolute = Storage::disk('public')->path($storedPath);

        if (! str_starts_with(mime_content_type($absolute) ?: '', 'image/')) {
            return null;
        }

        $manager = new ImageManager(new Driver());

        $thumb = $manager->read($absolute)->cover(300, 300);

        $thumbPath = str_replace('chat-media/', 'chat-media/thumbs/', $storedPath);

        Storage::disk('public')->makeDirectory('chat-media/thumbs');
        Storage::disk('public')->put($thumbPath, (string) $thumb->encode());

        return $thumbPath;
    }
}
