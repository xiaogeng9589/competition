<?php

namespace App\Jobs;

use App\Models\System\User;
use App\Models\System\PatientMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendSystemMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $clinicId;
    protected $roleNames;
    protected $title;
    protected $content;
    protected $senderId;

    /**
     * 创建一个新的任务实例
     * 
     * @param int|null $clinicId 诊所ID，null表示全局消息
     * @param array $roleNames 目标角色名称数组，如 ['医生', '护士']
     * @param string $title 消息标题
     * @param string $content 消息内容
     * @param int $senderId 发送者用户ID
     */
    public function __construct($clinicId, array $roleNames, string $title, string $content, int $senderId)
    {
        $this->clinicId = $clinicId;
        $this->roleNames = $roleNames;
        $this->title = $title;
        $this->content = $content;
        $this->senderId = $senderId;
    }

    /**
     * 执行任务
     */
    public function handle(): void
    {
        try {
            // 查询目标用户
            $query = User::query();
            
            // 如果指定了诊所，只发送给该诊所的用户
            if ($this->clinicId) {
                $query->where('clinic_id', $this->clinicId);
            }
            
            // 根据角色筛选用户（支持角色编码）
            if (!empty($this->roleNames)) {
                $query->whereHas('role', function ($q) {
                    $q->whereIn('code', $this->roleNames);
                });
            }
            
            $users = $query->get();
            
            // 批量创建消息记录
            $messages = [];
            $now = now();
            
            foreach ($users as $user) {
                $messages[] = [
                    'user_id' => $user->id,
                    'clinic_id' => $user->clinic_id,
                    'title' => $this->title,
                    'content' => $this->content,
                    'type' => 'system',
                    'channel' => 'web',
                    'status' => 1,
                    'is_read' => false,
                    'sender_id' => $this->senderId,
                    'send_time' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            
            // 批量插入消息
            if (!empty($messages)) {
                PatientMessage::insert($messages);
                
                Log::info('系统消息发送成功', [
                    'sender_id' => $this->senderId,
                    'clinic_id' => $this->clinicId,
                    'roles' => $this->roleNames,
                    'recipient_count' => count($messages)
                ]);
            }
            
        } catch (\Exception $e) {
            Log::error('系统消息发送失败', [
                'sender_id' => $this->senderId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }
}
