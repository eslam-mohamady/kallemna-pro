<?php

namespace App\Http\Controllers\Api;

use App\Events\MessageDelivered;
use App\Events\MessagesRead;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\MessageReceipt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReceiptController extends Controller
{
    /**
     * Mark all messages from others in this conversation as delivered to me.
     * Called by the client when messages arrive.
     */
    public function delivered(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $me = $request->user();

        $affected = DB::transaction(function () use ($conversation, $me) {
            $messageIds = $conversation->messages()
                ->where('user_id', '!=', $me->id)
                ->whereNotIn('id', MessageReceipt::where('user_id', $me->id)
                    ->whereNotNull('delivered_at')
                    ->select('message_id'))
                ->pluck('id');

            foreach ($messageIds as $messageId) {
                MessageReceipt::updateOrCreate(
                    ['message_id' => $messageId, 'user_id' => $me->id],
                    ['delivered_at' => now()]
                );
            }

            return $messageIds;
        });

        if ($affected->isNotEmpty()) {
            $senderId = $conversation->messages()
                ->whereIn('id', $affected)
                ->pluck('user_id')
                ->unique()
                ->values();

            broadcast(new MessageDelivered(
                $conversation->id,
                $senderId->first() ?? 0,
                $affected->all(),
                $me->id
            ))->toOthers();
        }

        return response()->json(['delivered' => $affected->count()]);
    }

    /**
     * Mark all messages from others in this conversation as read by me.
     * Called by the client when the conversation is opened / visible.
     */
    public function read(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $me = $request->user();

        $affected = DB::transaction(function () use ($conversation, $me) {
            $messageIds = $conversation->messages()
                ->where('user_id', '!=', $me->id)
                ->whereNotIn('id', MessageReceipt::where('user_id', $me->id)
                    ->whereNotNull('read_at')
                    ->select('message_id'))
                ->pluck('id');

            foreach ($messageIds as $messageId) {
                MessageReceipt::updateOrCreate(
                    ['message_id' => $messageId, 'user_id' => $me->id],
                    ['delivered_at' => now(), 'read_at' => now()]
                );
            }

            return $messageIds;
        });

        if ($affected->isNotEmpty()) {
            broadcast(new MessagesRead($conversation->id, $affected->all(), $me->id))->toOthers();
        }

        return response()->json(['read' => $affected->count()]);
    }
}
