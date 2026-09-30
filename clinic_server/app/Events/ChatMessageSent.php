<?php

namespace App\Events;

use App\Models\Chat\ChatMessage;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ChatMessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $message;
    public $receiverId;
    public $clinicId;

    /**
     * Create a new event instance.
     */
    public function __construct(ChatMessage $message)
    {
        $this->message = $message->load('sender');
        
        // 获取接收者 ID
        $conversation = $message->conversation;
        $this->clinicId = (int) $conversation->clinic_id;
        $this->receiverId = ($conversation->user_one_id === $message->sender_id) 
            ? $conversation->user_two_id 
            : $conversation->user_one_id;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('workspace.clinic.' . $this->clinicId . '.chat.' . $this->receiverId),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'chat.message_sent';
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'message' => [
                'id' => $this->message->id,
                'conversation_id' => $this->message->conversation_id,
                'content' => $this->message->content,
                'type' => $this->message->type,
                'is_read' => $this->message->is_read,
                'created_at' => $this->message->created_at->format('Y-m-d H:i:s'),
                'sender' => [
                    'id' => $this->message->sender->id,
                    'name' => $this->message->sender->real_name,
                    'avatar' => $this->message->sender->avatar,
                ]
            ]
        ];
    }
}
