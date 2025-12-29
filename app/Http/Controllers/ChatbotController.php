<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use League\Csv\Writer;

class ChatbotController extends Controller
{
    public function globalrizeWebhook(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required',
            'message' => 'required',
            'sender_type' => 'required', // 'user', 'bot', or 'admin'
        ]);

        $conversation = Conversation::firstOrCreate(
            ['platform_user_id' => $validated['user_id'], 'platform' => 'globalrize']
        );

        $conversation->messages()->create([
            'sender_type' => $validated['sender_type'],
            'content' => $validated['message'],
            'timestamp' => now(),
        ]);

        return response()->json(['status' => 'OK']);
    }

    public function sendpulseWebhook(Request $request)
    {
        $events = $request->all();

        if (!is_array($events)) {
            return response()->json(['error' => 'Invalid payload'], 400);
        }

        foreach ($events as $event) {
            if (isset($event['contact_id'], $event['message'], $event['sender_type'])) {
                $conversation = Conversation::firstOrCreate(
                    ['platform_user_id' => $event['contact_id'], 'platform' => 'sendpulse']
                );

                $conversation->messages()->create([
                    'sender_type' => $event['sender_type'],
                    'content' => $event['message'],
                    'timestamp' => now(),
                ]);
            }
        }

        return response()->json(['status' => 'OK']);
    }

    /**
     * Handle webhook from n8n
     */
    public function n8nWebhook(Request $request)
    {
        // n8n might send the data directly in the body or wrapped in a 'body' key
        $data = $request->input('body') ?? $request->all();

        // Ensure we are working with an array of items
        $items = is_array($data) && isset($data[0]) ? $data : [$data];

        foreach ($items as $item) {
            // Extract info - handle cases where it's nested or flat
            $info = $item['info'] ?? $item; 
            
            // Common field names from SendPulse/n8n
            $userId = $info['contact_id'] ?? $info['user_id'] ?? $info['id'] ?? null;
            $message = $info['message'] ?? $info['text'] ?? $info['last_message'] ?? null;
            $senderType = $info['sender_type'] ?? 'user'; 
            $platform = $info['platform'] ?? 'sendpulse';

            if ($userId && $message) {
                $conversation = Conversation::firstOrCreate(
                    ['platform_user_id' => $userId, 'platform' => $platform]
                );

                $conversation->messages()->create([
                    'sender_type' => $senderType,
                    'content' => $message,
                    'timestamp' => now(),
                ]);
            }
        }

        return response()->json(['status' => 'OK']);
    }

    public function exportConversations()
    {
        $messages = Message::with('conversation')
            ->join('conversations', 'messages.conversation_id', '=', 'conversations.id')
            ->select(
                'conversations.platform',
                'conversations.platform_user_id',
                'messages.sender_type',
                'messages.content',
                'messages.timestamp'
            )
            ->orderBy('messages.timestamp', 'asc')
            ->get();

        $header = ['Platform', 'User ID', 'Sender', 'Message', 'Timestamp'];
        $csv = Writer::createFromFileObject(new \SplTempFileObject());
        $csv->insertOne($header);

        foreach ($messages as $message) {
            $csv->insertOne([
                $message->platform,
                $message->platform_user_id,
                $message->sender_type,
                $message->content,
                $message->timestamp,
            ]);
        }

        return Response::make($csv->toString(), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="conversations.csv"',
        ]);
    }

    public function getMessages()
    {
        $messages = Message::join('conversations', 'messages.conversation_id', '=', 'conversations.id')
            ->select(
                'conversations.platform',
                'conversations.platform_user_id',
                'messages.sender_type',
                'messages.content',
                'messages.timestamp'
            )
            ->orderBy('messages.timestamp', 'desc')
            ->get();

        return response()->json($messages);
    }
}
