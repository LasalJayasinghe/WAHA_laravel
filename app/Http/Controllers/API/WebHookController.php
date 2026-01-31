<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class WebHookController extends Controller
{
    /**
     * Handle incoming webhook messages (GET).
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getMessages(Request $request)
    {
        if ($request->has('event') && $request->input('event') === 'message') {
            return $this->recieveMessage($request->payload ?? [], $request->me ?? []);
        }
    }

    private function recieveMessage(array $payload, array $me): JsonResponse
    {
        $sender_id = $payload['_data']['from'] ?? null;
        $message_timestamp = $payload['_data']['timestamp'] ?? null;

        DB::beginTransaction();

        $existingChat = Chat::where(['group_jid' => $sender_id, 'type' => Chat::CHAT_TYPE_PRIVATE])->first();
        if ($existingChat) {
            Log::info('Chat already exists with ID: ' . $existingChat->id);
        } else {
            $chat = new Chat();
            $chat->type = Chat::CHAT_TYPE_PRIVATE;
            $chat->group_jid = $sender_id;
            $chat->last_message_at = now();
            $chat->save();
        }

        $existingSender = User::where(['whatsapp_jid' => $sender_id])->first();
        if ($existingSender) {
            Log::info('User already exists with ID: ' . $existingSender->id);
        } else {
            $user = new User();
            $user->name = $payload['_data']['notifyName'] ?? 'Unknown';
            $user->whatsapp_jid = $sender_id;
            $user->is_bot = false;
            $user->save();
        }

        $message = new Message();
        $message->chat_id = $chat->id ?? $existingChat->id;
        $message->sender_id = $user->id ?? $existingSender->id;
        $message->body = $payload['_data']['body'] ?? '';
        $message->type = Message::MESSAGE_TYPE_TEXT;
        $message->status = Message::MESSAGE_STATUS_READ;
        $message->waha_message_id = $payload['_data']['id']['id'] ?? null;
        $message->sent_at = $message_timestamp ?? null;
        $message->save();

        DB::commit();


        return response()->json([
            'success' => true,
        ], 200);
    }

    public function sendMessage(Request $request)
    {
        $request->validate([
            'reciever_id' => 'nullable|string',
            'reciever_number' => [
                'nullable',
                'string',
                'regex:/^94\d{9}$/', // Validate number format: 94 + 9 digits
            ],
            'message' => 'required|string',
        ], [
            'reciever_number.regex' => 'The receiver number must start with 94 and be 11 digits long.',
        ]);

        $receiverId = $request->reciever_id ?? $request->reciever_number;
        $apiKey = env('WAHA_API_KEY');

        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'X-Api-Key' => $apiKey,
        ])->post('http://localhost:3000/api/sendText', [
            'chatId' => $receiverId,
            'text' => $request->message,
            'session' => 'default',
        ]);

        if ($response->successful()) {
            $data = $response->json();

            $wahaData = $data['_data'] ?? [];

            $messageId = $wahaData['id']['id'] ?? null;
            $type = $wahaData['type'] ?? 'chat';
            $body = $wahaData['body'] ?? '';
            $receiverId = $wahaData['to']['_serialized'] ?? $receiverId;
            $timestamp = $wahaData['t'] ?? now()->timestamp;

            // Ensure Chat exists
            $chat = Chat::firstOrCreate(
                ['group_jid' => $receiverId],
                [
                    'type' => Chat::CHAT_TYPE_PRIVATE,
                    'last_message_at' => now(),
                ]
            );

            // Ensure Receiver exists
            $receiver = User::firstOrCreate(
                ['whatsapp_jid' => $receiverId]
            );

            // Save Message
            $messageModel = new Message();
            $messageModel->chat_id = $chat->id;
            $messageModel->receiver_id = $receiver->id;
            $messageModel->body = $body;
            $messageModel->type = $type === 'chat' ? Message::MESSAGE_TYPE_TEXT : Message::MESSAGE_TYPE_MEDIA;
            $messageModel->status = Message::MESSAGE_STATUS_SENT;
            $messageModel->waha_message_id = $messageId;
            $messageModel->sent_at = $timestamp;
            $messageModel->save();

            return response()->json(['success' => true, 'message' => 'Message sent successfully']);
        } else {
            return response()->json([
                'success' => false,
                'status' => $response->status(),
                'body' => $response->body(),
            ], $response->status());
        }
    }
}
