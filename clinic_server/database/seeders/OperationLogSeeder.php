<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\System\OperationLog;
use App\Models\System\User;
use App\Models\System\Role;
use Carbon\Carbon;

class OperationLogSeeder extends Seeder
{
    /**
     * 填充操作日志数据
     */
    public function run(): void
    {
        OperationLog::truncate();

        // 获取用户
        $adminRole = Role::where('code', 'ADMIN')->first();
        $doctorRole = Role::where('code', 'DOCTOR')->first();
        $receptionistRole = Role::where('code', 'RECEPTIONIST')->first();
        
        $clinic1Admin = User::where('clinic_id', 1)->where('role_id', $adminRole->id)->first();
        $clinic2Admin = User::where('clinic_id', 2)->where('role_id', $adminRole->id)->first();
        $clinic1Doctors = User::where('clinic_id', 1)->where('role_id', $doctorRole->id)->get();
        $clinic2Doctors = User::where('clinic_id', 2)->where('role_id', $doctorRole->id)->get();
        $clinic1Receptionist = User::where('clinic_id', 1)->where('role_id', $receptionistRole->id)->first();

        $logs = [
            // 诊所1的操作日志
            [
                'user_id' => $clinic1Admin->id ?? 2,
                'clinic_id' => 1,
                'type' => '登录',
                'perm_code' => 'LOGIN',
                'description' => '用户登录系统',
                'ip' => '192.168.1.100',
                'operation_time' => Carbon::now()->subDays(3),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'user_id' => $clinic1Doctors[0]->id ?? 3,
                'clinic_id' => 1,
                'type' => '登录',
                'perm_code' => 'LOGIN',
                'description' => '用户登录系统',
                'ip' => '192.168.1.101',
                'operation_time' => Carbon::now()->subDays(2),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'user_id' => $clinic1Doctors[0]->id ?? 3,
                'clinic_id' => 1,
                'type' => '诊断',
                'perm_code' => 'DIAGNOSIS_CREATE',
                'description' => '为患者张三开具诊断单，诊断：急性上呼吸道感染',
                'ip' => '192.168.1.101',
                'operation_time' => Carbon::now()->subDays(2)->addMinutes(30),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'user_id' => $clinic1Doctors[0]->id ?? 3,
                'clinic_id' => 1,
                'type' => '处方',
                'perm_code' => 'PRESCRIPTION_CREATE',
                'description' => '为患者张三开具处方，处方号：RX202601110001',
                'ip' => '192.168.1.101',
                'operation_time' => Carbon::now()->subDays(2)->addMinutes(45),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'user_id' => $clinic1Receptionist->id ?? 6,
                'clinic_id' => 1,
                'type' => '挂号',
                'perm_code' => 'REGISTER_CREATE',
                'description' => '为患者王五创建挂号记录，挂号类型：普通门诊',
                'ip' => '192.168.1.102',
                'operation_time' => Carbon::now()->subDay(),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'user_id' => $clinic1Receptionist->id ?? 6,
                'clinic_id' => 1,
                'type' => '结算',
                'perm_code' => 'SETTLEMENT_CASH',
                'description' => '为患者张三完成现金结算，金额：¥82.00',
                'ip' => '192.168.1.102',
                'operation_time' => Carbon::now()->subDays(2)->addHours(1),
                'created_at' => now(),
                'updated_at' => now()
            ],
            // 诊所2的操作日志
            [
                'user_id' => $clinic2Admin->id ?? 10,
                'clinic_id' => 2,
                'type' => '登录',
                'perm_code' => 'LOGIN',
                'description' => '用户登录系统',
                'ip' => '192.168.2.100',
                'operation_time' => Carbon::now()->subDays(3),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'user_id' => $clinic2Doctors[0]->id ?? 11,
                'clinic_id' => 2,
                'type' => '诊断',
                'perm_code' => 'DIAGNOSIS_CREATE',
                'description' => '为患者赵六开具诊断单，诊断：冠状动脉粥样硬化性心脏病',
                'ip' => '192.168.2.101',
                'operation_time' => Carbon::now()->subDays(3)->addMinutes(30),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'user_id' => $clinic2Doctors[0]->id ?? 11,
                'clinic_id' => 2,
                'type' => '处方',
                'perm_code' => 'PRESCRIPTION_CREATE',
                'description' => '为患者赵六开具处方，处方号：RX202601110003',
                'ip' => '192.168.2.101',
                'operation_time' => Carbon::now()->subDays(3)->addMinutes(45),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'user_id' => $clinic2Doctors[0]->id ?? 11,
                'clinic_id' => 2,
                'type' => '检查',
                'perm_code' => 'EXAMINATION_CREATE',
                'description' => '为患者赵六开具检查单：心电图、血脂四项',
                'ip' => '192.168.2.101',
                'operation_time' => Carbon::now()->subDays(3)->addMinutes(20),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'user_id' => $clinic2Admin->id ?? 10,
                'clinic_id' => 2,
                'type' => '用户管理',
                'perm_code' => 'USER_CREATE',
                'description' => '创建新用户：药剂师吴刚',
                'ip' => '192.168.2.100',
                'operation_time' => Carbon::now()->subDays(5),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'user_id' => $clinic2Admin->id ?? 10,
                'clinic_id' => 2,
                'type' => '角色管理',
                'perm_code' => 'ROLE_ASSIGN_PERMISSION',
                'description' => '为药剂师角色分配权限',
                'ip' => '192.168.2.100',
                'operation_time' => Carbon::now()->subDays(5)->addMinutes(10),
                'created_at' => now(),
                'updated_at' => now()
            ],
        ];

        OperationLog::insert($logs);
    }
}
