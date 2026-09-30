<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Fee\SettlementRecord;
use App\Jobs\SendPaymentReminderJob;
use Carbon\Carbon;

class SendScheduledReminders extends Command
{
    /**
     * 命令名称
     *
     * @var string
     */
    protected $signature = 'reminders:send';

    /**
     * 命令描述
     *
     * @var string
     */
    protected $description = '发送缴费提醒';

    /**
     * 执行命令
     */
    public function handle()
    {
        $this->info('开始发送提醒消息...');
        
        // 发送缴费提醒（未结算超过1天的记录）
        $this->sendPaymentReminders();
        
        $this->info('提醒消息发送完成！');
    }
    
    /**
     * 发送缴费提醒
     */
    protected function sendPaymentReminders()
    {
        // 查找未结算超过1天的记录
        $oneDayAgo = Carbon::now()->subDay();
        
        $settlements = SettlementRecord::where('status', 'unpaid')
            ->where('created_at', '<=', $oneDayAgo)
            ->get();
        
        foreach ($settlements as $settlement) {
            SendPaymentReminderJob::dispatch($settlement->id);
        }
        
        $this->info("已发送 {$settlements->count()} 条缴费提醒");
    }
}
