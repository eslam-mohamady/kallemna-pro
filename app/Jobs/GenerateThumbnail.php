<?php

namespace App\Jobs;

use App\Models\Message;
use App\Services\MediaService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateThumbnail implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Message $message
    ) {}

    public function handle(MediaService $media): void
    {
        if (! $this->message->media_path) {
            return;
        }

        $thumb = $media->makeThumbnail($this->message->media_path);

        if ($thumb) {
            $this->message->update(['media_thumb_path' => $thumb]);
        }
    }
}
