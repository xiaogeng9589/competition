<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\System\PatientMessage;
use App\Models\System\User;
use App\Models\System\Role;
use Carbon\Carbon;

class MessageSeeder extends Seeder
{
    /**
     * 填充消息数据
     */
    public function run(): void
    {
        PatientMessage::truncate();

        // 获取用户
        $doctorRole = Role::where('code', 'DOCTOR')->first();
        $nurseRole = Role::where('code', 'NURSE')->first();
        $adminRole = Role::where('code', 'ADMIN')->first();
        
        $clinic1Admin = User::where('clinic_id', 1)->where('role_id', $adminRole->id)->first();
        $clinic2Admin = User::where('clinic_id', 2)->where('role_id', $adminRole->id)->first();
        $clinic1Doctors = User::where('clinic_id', 1)->where('role_id', $doctorRole->id)->get();
        $clinic2Doctors = User::where('clinic_id', 2)->where('role_id', $doctorRole->id)->get();
        $clinic1Nurse = User::where('clinic_id', 1)->where('role_id', $nurseRole->id)->first();

        $messages = [
            // 系统消息（发给诊所1的医生）
            [
                'user_id' => $clinic1Doctors[0]->id ?? 3,
                'clinic_id' => 1,
                'patient_id' => null,
                'type' => 'system',
                'title' => '系统升级通知',
                'content' => '系统将于今晚22:00进行升级维护，届时将暂停服务约1小时，请提前做好准备。升级内容包括：1.优化处方开具流程 2.新增检查结果自动提醒功能 3.修复已知问题',
                'channel' => '系统内',
                'status' => 1,
                'is_read' => false,
                'sender_id' => $clinic1Admin->id ?? 2,
                'send_time' => Carbon::now()->subHour(),
                'relate_id' => null,
                'related_type' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'user_id' => $clinic1Doctors[1]->id ?? 4,
                'clinic_id' => 1,
                'patient_id' => null,
                'type' => 'system',
                'title' => '系统升级通知',
                'content' => '系统将于今晚22:00进行升级维护，届时将暂停服务约1小时，请提前做好准备。',
                'channel' => '系统内',
                'status' => 1,
                'is_read' => true,
                'sender_id' => $clinic1Admin->id ?? 2,
                'send_time' => Carbon::now()->subHour(),
                'relate_id' => null,
                'related_type' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'user_id' => $clinic1Nurse->id ?? 5,
                'clinic_id' => 1,
                'patient_id' => null,
                'type' => 'system',
                'title' => '培训通知',
                'content' => '明天上午10:00在会议室进行新系统培训，请准时参加。培训内容：护理记录填写规范、检查结果录入流程。',
                'channel' => '系统内',
                'status' => 1,
                'is_read' => false,
                'sender_id' => $clinic1Admin->id ?? 2,
                'send_time' => Carbon::now()->subHours(2),
                'relate_id' => null,
                'related_type' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            // 预约提醒消息
            [
                'user_id' => null,
                'clinic_id' => 1,
                'patient_id' => 1, // 张三
                'type' => 'appointment_reminder',
                'title' => '预约就诊提醒',
                'content' => '尊敬的张三，您预约的就诊时间为明天上午10:00，科室：内科，医生：张伟。请携带身份证和医保卡准时就诊。如需取消请提前联系我们。',
                'channel' => '系统内',
                'status' => 1,
                'is_read' => false,
                'sender_id' => null,
                'send_time' => Carbon::now()->subDay(),
                'relate_id' => 1,
                'related_type' => 'appointment',
                'created_at' => now(),
                'updated_at' => now()
            ],
            // 缴费提醒消息
            [
                'user_id' => null,
                'clinic_id' => 2,
                'patient_id' => 6, // 孙八
                'type' => 'payment_reminder',
                'title' => '未结算费用提醒',
                'content' => '尊敬的孙八，您有未结算的费用 ¥120.00，包含挂号费、检查费、药费。请及时到收费窗口或通过线上渠道缴费。',
                'channel' => '系统内',
                'status' => 1,
                'is_read' => false,
                'sender_id' => null,
                'send_time' => Carbon::now()->subDay(),
                'relate_id' => 4,
                'related_type' => 'settlement',
                'created_at' => now(),
                'updated_at' => now()
            ],
            // 诊所2的系统消息
            [
                'user_id' => $clinic2Doctors[0]->id ?? 11,
                'clinic_id' => 2,
                'patient_id' => null,
                'type' => 'system',
                'title' => '排班调整通知',
                'content' => '下周一您的门诊时间调整为下午14:00-18:00，请知悉。如有问题请联系管理员。',
                'channel' => '系统内',
                'status' => 1,
                'is_read' => false,
                'sender_id' => $clinic2Admin->id ?? 10,
                'send_time' => Carbon::now()->subHours(3),
                'relate_id' => null,
                'related_type' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'user_id' => $clinic2Doctors[1]->id ?? 12,
                'clinic_id' => 2,
                'patient_id' => null,
                'type' => 'system',
                'title' => '药品库存预警',
                'content' => '以下药品库存不足，请及时补充：硝苯地平缓释片（当前库存50盒，预警线10盒）。',
                'channel' => '系统内',
                'status' => 1,
                'is_read' => true,
                'sender_id' => null,
                'send_time' => Carbon::now()->subHours(5),
                'relate_id' => null,
                'related_type' => null,
                'created_at' => now(),
                'updated_at' => now()
            ],
            // 检查结果通知
            [
                'user_id' => null,
                'clinic_id' => 2,
                'patient_id' => 4, // 赵六
                'type' => 'examination_result',
                'title' => '检查结果已出',
                'content' => '尊敬的赵六，您的心电图和血脂四项检查结果已出，请到诊所查看或咨询您的主治医生。',
                'channel' => '系统内',
                'status' => 1,
                'is_read' => false,
                'sender_id' => null,
                'send_time' => Carbon::now()->subDays(2),
                'relate_id' => 3,
                'related_type' => 'examination',
                'created_at' => now(),
                'updated_at' => now()
            ],
        ];

        PatientMessage::insert($messages);
    }
}
