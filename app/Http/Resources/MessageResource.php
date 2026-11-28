<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class MessageResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'conversation_id' => $this->conversation_id,
            'type' => $this->type,
            'body' => $this->body,
            'sender' => new UserResource($this->whenLoaded('sender')),
            'edited_at' => $this->edited_at?->toIso8601String(),
            'media_url' => $this->media_path ? Storage::disk('public')->url($this->media_path) : null,
            'media_thumb_url' => $this->media_thumb_path ? Storage::disk('public')->url($this->media_thumb_path) : null,
            'media_mime' => $this->media_mime,
            'media_original_name' => $this->media_original_name,
            'receipts' => $this->whenLoaded('receipts', fn () => $this->receipts->map(fn ($r) => [
                'user_id' => $r->user_id,
                'delivered_at' => $r->delivered_at?->toIso8601String(),
                'read_at' => $r->read_at?->toIso8601String(),
            ])),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
