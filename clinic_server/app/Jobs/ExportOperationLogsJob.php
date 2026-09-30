<?php

namespace App\Jobs;

use App\Models\System\OperationLog;
use App\Models\System\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\OperationLogExport;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class ExportOperationLogsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $userId;
    protected $clinicId;
    protected $startTime;
    protected $endTime;
    protected $fileName;
    protected $workspaceType;
    protected $workspaceId;
    protected $organizationId;

    /**
     * 创建一个新的任务实例
     */
    public function __construct($userId, $clinicId, $startTime, $endTime, $workspaceType = 'clinic', $workspaceId = null, $organizationId = null)
    {
        $this->userId = $userId;
        $this->clinicId = $clinicId;
        $this->startTime = $startTime;
        $this->endTime = $endTime;
        $this->workspaceType = $workspaceType;
        $this->workspaceId = $workspaceId;
        $this->organizationId = $organizationId;
        $this->fileName = 'operation_logs_' . date('YmdHis') . '.xlsx';
    }

    /**
     * 执行任务
     */
    public function handle(): void
    {
        try {
            // 导出操作日志为Excel文件
            $filePath = 'exports/' . $this->workspaceType . '/' . ($this->workspaceId ?? 0) . '/' . $this->fileName;
            
            Excel::store(
                new OperationLogExport($this->clinicId, $this->startTime, $this->endTime, $this->organizationId),
                $filePath,
                'local'
            );
            
            // 记录导出成功日志
            Log::info('操作日志导出成功', [
                'user_id' => $this->userId,
                'clinic_id' => $this->clinicId,
                'workspace_type' => $this->workspaceType,
                'workspace_id' => $this->workspaceId,
                'organization_id' => $this->organizationId,
                'file_name' => $this->fileName,
                'file_path' => $filePath
            ]);
            
            // 可以在这里发送通知给用户，告知导出完成
            // 例如：创建系统消息通知用户下载
            
        } catch (\Exception $e) {
            Log::error('操作日志导出失败', [
                'user_id' => $this->userId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }
}
