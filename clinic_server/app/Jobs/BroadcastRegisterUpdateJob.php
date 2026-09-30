<?php

namespace App\Jobs;

use App\Events\RegisterRecordUpdated;
use App\Models\Patient\RegisterRecord;
use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class BroadcastRegisterUpdateJob
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $registerId;
    protected $action;

    /**
     * Create a new job instance.
     *
     * @param int $registerId 挂号记录ID
     * @param string $action 操作类型: created, updated, cancelled, called
     */
    public function __construct(int $registerId, string $action)
    {
        $this->registerId = $registerId;
        $this->action = $action;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $registerRecord = RegisterRecord::with(['patient', 'department', 'doctor'])
                ->find($this->registerId);

            if (!$registerRecord) {
                Log::warning('挂号记录不存在', ['register_id' => $this->registerId]);
                return;
            }

            // 触发广播事件
            event(new RegisterRecordUpdated($registerRecord, $this->action));

            Log::info('挂号记录更新广播成功', [
                'register_id' => $this->registerId,
                'action' => $this->action,
                'clinic_id' => $registerRecord->clinic_id
            ]);

        } catch (\Exception $e) {
            Log::error('挂号记录更新广播失败', [
                'register_id' => $this->registerId,
                'action' => $this->action,
                'error' => $e->getMessage()
            ]);

            throw $e;
        }
    }
}
