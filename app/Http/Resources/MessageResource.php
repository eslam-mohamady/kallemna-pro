<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'conversation_id' => $this->conversation_id,
            'type' => $this->type,
            'body' => $this->body,
            'sender' => new UserResource($this->whenLoaded('sender')),
            'edited_at' => $this->edited_at?->toIso8601String(),
            'receipts' => $this->whenLoaded('receipts', fn () => $this->receipts->map(fn ($r) => [
                'user_id' => $r->user_id,
                'delivered_at' => $r->delivered_at?->toIso8601String(),
                'read_at' => $r->read_at?->toIso8601String(),
            ])),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
