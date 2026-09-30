<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\System\User;
use App\Models\System\Role;

class UsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 清空用户表
        User::truncate();

        // 获取所有角色ID
        $superAdminRole = Role::where('code', 'SUPER')->first();
        $ownerRole = Role::where('code', 'OWNER')->first();
        $clinicAdminRole = Role::where('code', 'ADMIN')->first();
        $doctorRole = Role::where('code', 'DOCTOR')->first();
        $tcmDoctorRole = Role::where('code', 'DOCTOR_TCM')->first();
        $nurseRole = Role::where('code', 'NURSE')->first();
        $receptionistRole = Role::where('code', 'RECEPTIONIST')->first();
        $pharmacistRole = Role::where('code', 'PHARMACIST')->first();
        $financeRole = Role::where('code', 'FINANCE')->first();
        $stockManagerRole = Role::where('code', 'STOCK_MANAGER')->first();
        $examTechRole = Role::where('code', 'EXAM_TECH')->first();
        $operatorRole = Role::where('code', 'OPERATOR')->first();
        $chainAdminRole = Role::where('code', 'CHAIN_ADMIN')->first();
        $complianceRole = Role::where('code', 'COMPLIANCE')->first();

        $now = now();
        $password = Hash::make('123456'); // 统一密码方便测试

        $users = [
            // ==================== 超级管理员 ====================
            [
                'clinic_id' => null,
                'role_id' => $superAdminRole->id,
                'username' => 'super',
                'real_name' => '系统超级管理员',
                'password' => $password,
                'phone' => '13800138000',
                'gender' => 1,
                'creator_id' => null,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
            
            // ==================== 诊所1员工 ====================
            // 诊所1老板/经营者
            [
                'clinic_id' => 1,
                'role_id' => $ownerRole->id,
                'username' => 'owner_001',
                'real_name' => '阳光诊所负责人',
                'password' => $password,
                'phone' => '13800138002',
                'gender' => 1,
                'creator_id' => 1,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
            // 诊所1管理员
            [
                'clinic_id' => 1,
                'role_id' => $clinicAdminRole->id,
                'username' => 'admin_001',
                'real_name' => '阳光诊所管理员',
                'password' => $password,
                'phone' => '13800138001',
                'gender' => 1,
                'creator_id' => 1,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
            // 诊所1医生1
            [
                'clinic_id' => 1,
                'role_id' => $doctorRole->id,
                'username' => 'doctor_001',
                'real_name' => '张伟',
                'password' => $password,
                'phone' => '13800138003',
                'gender' => 1,
                'creator_id' => 2,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
            // 诊所1医生2
            [
                'clinic_id' => 1,
                'role_id' => $doctorRole->id,
                'username' => 'doctor_002',
                'real_name' => '李明',
                'password' => $password,
                'phone' => '13800138004',
                'gender' => 1,
                'creator_id' => 2,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
            // 诊所1中医医生
            [
                'clinic_id' => 1,
                'role_id' => $tcmDoctorRole->id,
                'username' => 'tcm_001',
                'real_name' => '林一针',
                'password' => $password,
                'phone' => '13800138017',
                'gender' => 1,
                'creator_id' => 2,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
            // 诊所1护士
            [
                'clinic_id' => 1,
                'role_id' => $nurseRole->id,
                'username' => 'nurse_001',
                'real_name' => '刘芳',
                'password' => $password,
                'phone' => '13800138005',
                'gender' => 2,
                'creator_id' => 2,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
            // 诊所1前台
            [
                'clinic_id' => 1,
                'role_id' => $receptionistRole->id,
                'username' => 'reception_001',
                'real_name' => '杨丽',
                'password' => $password,
                'phone' => '13800138006',
                'gender' => 2,
                'creator_id' => 2,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
            // 诊所1药剂师
            [
                'clinic_id' => 1,
                'role_id' => $pharmacistRole->id,
                'username' => 'pharmacist_001',
                'real_name' => '陈强',
                'password' => $password,
                'phone' => '13800138007',
                'gender' => 1,
                'creator_id' => 2,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
            // 诊所1财务
            [
                'clinic_id' => 1,
                'role_id' => $financeRole->id,
                'username' => 'finance_001',
                'real_name' => '周静',
                'password' => $password,
                'phone' => '13800138008',
                'gender' => 2,
                'creator_id' => 2,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
            // 诊所1库管/采购
            [
                'clinic_id' => 1,
                'role_id' => $stockManagerRole->id,
                'username' => 'stock_001',
                'real_name' => '许建仓',
                'password' => $password,
                'phone' => '13800138018',
                'gender' => 1,
                'creator_id' => 2,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
            // 诊所1检验/检查人员
            [
                'clinic_id' => 1,
                'role_id' => $examTechRole->id,
                'username' => 'exam_001',
                'real_name' => '马检验',
                'password' => $password,
                'phone' => '13800138019',
                'gender' => 2,
                'creator_id' => 2,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
            // 诊所1运营/客服
            [
                'clinic_id' => 1,
                'role_id' => $operatorRole->id,
                'username' => 'operator_001',
                'real_name' => '高运营',
                'password' => $password,
                'phone' => '13800138020',
                'gender' => 2,
                'creator_id' => 2,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
            // 诊所1连锁总部管理员
            [
                'clinic_id' => 1,
                'role_id' => $chainAdminRole->id,
                'username' => 'chain_001',
                'real_name' => '区域总部管理员',
                'password' => $password,
                'phone' => '13800138021',
                'gender' => 1,
                'creator_id' => 1,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
            // 诊所1审计/合规员
            [
                'clinic_id' => 1,
                'role_id' => $complianceRole->id,
                'username' => 'compliance_001',
                'real_name' => '何合规',
                'password' => $password,
                'phone' => '13800138022',
                'gender' => 2,
                'creator_id' => 2,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],

            // ==================== 诊所2员工 ====================
            // 诊所2管理员
            [
                'clinic_id' => 2,
                'role_id' => $clinicAdminRole->id,
                'username' => 'admin_002',
                'real_name' => '健康门诊管理员',
                'password' => $password,
                'phone' => '13800138010',
                'gender' => 2,
                'creator_id' => 1,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
            // 诊所2医生1
            [
                'clinic_id' => 2,
                'role_id' => $doctorRole->id,
                'username' => 'doctor_003',
                'real_name' => '王建国',
                'password' => $password,
                'phone' => '13800138011',
                'gender' => 1,
                'creator_id' => 10,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
            // 诊所2医生2
            [
                'clinic_id' => 2,
                'role_id' => $doctorRole->id,
                'username' => 'doctor_004',
                'real_name' => '赵敏',
                'password' => $password,
                'phone' => '13800138012',
                'gender' => 2,
                'creator_id' => 10,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
            // 诊所2护士
            [
                'clinic_id' => 2,
                'role_id' => $nurseRole->id,
                'username' => 'nurse_002',
                'real_name' => '陈小红',
                'password' => $password,
                'phone' => '13800138013',
                'gender' => 2,
                'creator_id' => 10,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
            // 诊所2前台
            [
                'clinic_id' => 2,
                'role_id' => $receptionistRole->id,
                'username' => 'reception_002',
                'real_name' => '孙婷',
                'password' => $password,
                'phone' => '13800138014',
                'gender' => 2,
                'creator_id' => 10,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
            // 诊所2药剂师
            [
                'clinic_id' => 2,
                'role_id' => $pharmacistRole->id,
                'username' => 'pharmacist_002',
                'real_name' => '吴刚',
                'password' => $password,
                'phone' => '13800138015',
                'gender' => 1,
                'creator_id' => 10,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
            // 诊所2财务
            [
                'clinic_id' => 2,
                'role_id' => $financeRole->id,
                'username' => 'finance_002',
                'real_name' => '郑雪',
                'password' => $password,
                'phone' => '13800138016',
                'gender' => 2,
                'creator_id' => 10,
                'avatar' => null,
                'status' => 1,
                'last_login_time' => null,
                'created_at' => $now,
                'updated_at' => $now
            ],
        ];

        User::insert($users);
    }
}
