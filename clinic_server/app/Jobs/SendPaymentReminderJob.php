<?php

namespace App\Jobs;

use App\Models\Fee\SettlementRecord;
use App\Models\System\PatientMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendPaymentReminderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $settlementId;

    /**
     * 创建一个新的任务实例
     */
    public function __construct(int $settlementId)
    {
        $this->settlementId = $settlementId;
    }

    /**
     * 执行任务
     */
    public function handle(): void
    {
        try {
            // 查找结算记录
            $settlement = SettlementRecord::with(['patient', 'clinic'])
                ->find($this->settlementId);
            
            if (!$settlement) {
                Log::warning('结算记录不存在', ['settlement_id' => $this->settlementId]);
                return;
            }
            
            // 只对未结算的记录发送提醒
            if ($settlement->status === 'paid') {
                return;
            }
            
            // 构建提醒消息
            $title = '未结算费用提醒';
            $content = sprintf(
                '尊敬的患者，您有未结算的费用 ¥%.2f，请及时缴费。',
                $settlement->total_amount
            );
            
            // 创建患者消息
            PatientMessage::create([
                'user_id' => $settlement->patient->user_id ?? null,
                'patient_id' => $settlement->patient_id,
                'clinic_id' => $settlement->clinic_id,
                'title' => $title,
                'content' => $content,
                'type' => 'payment_reminder',
                'is_read' => false,
                'related_id' => $settlement->id,
                'related_type' => 'settlement',
            ]);
            
            Log::info('缴费提醒发送成功', [
                'settlement_id' => $this->settlementId,
                'patient_id' => $settlement->patient_id,
                'amount' => $settlement->total_amount
            ]);
            
        } catch (\Exception $e) {
            Log::error('缴费提醒发送失败', [
                'settlement_id' => $this->settlementId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }
}
