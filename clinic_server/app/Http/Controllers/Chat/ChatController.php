<?php

namespace App\Http\Controllers\Chat;
use App\Http\Controllers\Controller;

use App\Models\Chat\ChatConversation;
use App\Models\Chat\ChatMessage;
use App\Models\System\User;
use App\Events\ChatMessageSent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ChatController extends Controller
{
    /**
     * 获取当前用户可以聊天的诊所员工列表
     */
    public function getContacts()
    {
        $user = Auth::user();
        
        // 获取同诊所的其他员工（排除自己，且状态为启用）
        $contacts = User::where('clinic_id', $user->clinic_id)
            ->where('id', '!=', $user->id)
            ->where('status', 1)
            ->get(['id', 'real_name', 'username', 'avatar', 'role_id']);
            
        return response()->json([
            'code' => 200,
            'msg' => '获取成功',
            'data' => $contacts
        ]);
    }

    /**
     * 获取当前用户的活跃会话列表
     */
    public function getConversations()
    {
        $user = Auth::user();
        
        // 获取该用户的会话，并加载最新一条消息和对方用户信息
        $conversations = ChatConversation::where(function($query) use ($user) {
                $query->where('user_one_id', $user->id)
                      ->orWhere('user_two_id', $user->id);
            })
            ->where('clinic_id', $user->clinic_id)
            ->with(['latestMessage', 'userOne', 'userTwo'])
            ->orderBy('last_message_at', 'desc')
            ->get();
            
        $data = $conversations->map(function($conv) use ($user) {
            $otherUser = $conv->getOtherUser($user->id);
            return [
                'id' => $conv->id,
                'other_user' => [
                    'id' => $otherUser->id ?? null,
                    'name' => $otherUser->real_name ?? '未知用户',
                    'avatar' => $otherUser->avatar ?? null,
                    'is_online' => false, // 暂未实现实时在线状态追踪
                ],
                'last_message' => $conv->latestMessage ? [
                    'content' => $conv->latestMessage->content,
                    'time' => $conv->latestMessage->created_at->format('H:i'),
                    'type' => $conv->latestMessage->type,
                ] : null,
                'unread_count' => $conv->getUnreadCountForUser($user->id),
                'updated_at' => $conv->last_message_at ? $conv->last_message_at->toDateTimeString() : $conv->updated_at->toDateTimeString(),
            ];
        });
        
        return response()->json([
            'code' => 200,
            'msg' => '获取成功',
            'data' => $data
        ]);
    }

    /**
     * 分页获取指定会话的历史聊天记录
     */
    public function getMessages(Request $request, $id)
    {
        $user = Auth::user();
        $conversation = ChatConversation::findOrFail($id);
        
        // 权限检查
        if ($conversation->user_one_id !== $user->id && $conversation->user_two_id !== $user->id) {
            return response()->json(['code' => 403, 'msg' => '无权访问此会话'], 403);
        }
        
        $messages = $conversation->messages()
            ->with('sender')
            ->orderBy('created_at', 'asc')
            ->paginate($request->get('limit', 50));
            
        return response()->json([
            'code' => 200,
            'msg' => '获取成功',
            'data' => $messages
        ]);
    }

    /**
     * 发送新聊天消息
     */
    public function sendMessage(Request $request)
    {
        $request->validate([
            'receiver_id' => 'required|exists:users,id',
            'content' => 'required|string',
            'type' => 'nullable|in:text,image,file'
        ]);
        
        $user = Auth::user();
        $receiverId = (int)$request->receiver_id;
        
        if ($user->id === $receiverId) {
            return response()->json(['code' => 400, 'msg' => '不能给自己发消息'], 400);
        }

        // 确定 user_one_id 始终小于 user_two_id 以保证唯一性
        $userOneId = min($user->id, $receiverId);
        $userTwoId = max($user->id, $receiverId);
        
        $conversation = ChatConversation::firstOrCreate([
            'clinic_id' => $user->clinic_id,
            'user_one_id' => $userOneId,
            'user_two_id' => $userTwoId,
        ]);

        $message = DB::transaction(function() use ($conversation, $user, $request) {
            $msg = ChatMessage::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $user->id,
                'content' => $request->content,
                'type' => $request->get('type', 'text'),
                'is_read' => false,
            ]);
            
            $conversation->update(['last_message_at' => now()]);
            
            return $msg;
        });

        // 触发广播
        broadcast(new ChatMessageSent($message))->toOthers();

        return response()->json([
            'code' => 200,
            'msg' => '发送成功',
            'data' => $message
        ]);
    }

    /**
     * 将某个会话的消息全部标记为已读
     */
    public function markAsRead(Request $request)
    {
        $request->validate([
            'conversation_id' => 'required|exists:chat_conversations,id'
        ]);
        
        $user = Auth::user();
        $conversationId = $request->conversation_id;
        
        ChatMessage::where('conversation_id', $conversationId)
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);
            
        return response()->json([
            'code' => 200,
            'msg' => '标记成功',
            'data' => null
        ]);
    }
}
