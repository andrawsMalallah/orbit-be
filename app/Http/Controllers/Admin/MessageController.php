<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMessageRequest;
use App\Http\Resources\MessageResource;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MessageController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $messages = Message::query()
            ->orderByDesc('created_at')
            ->paginate(15);

        return MessageResource::collection($messages)->additional([
            'unread_count' => $this->countUnread(),
        ]);
    }

    public function unreadCount(): JsonResponse
    {
        return response()->json(['unread_count' => $this->countUnread()]);
    }

    public function update(UpdateMessageRequest $request, Message $message): MessageResource
    {
        $message->update($request->validated());

        return new MessageResource($message);
    }

    public function destroy(Message $message): JsonResponse
    {
        $message->delete();

        return response()->json(['message' => 'Message deleted successfully.']);
    }

    private function countUnread(): int
    {
        return Message::query()->where('is_read', false)->count();
    }
}
