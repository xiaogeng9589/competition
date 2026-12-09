<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PlatformDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $now = now();
            $superId = DB::table('users')->where('username', 'super')->value('id') ?? 1;
            $soloEditionId = DB::table('clinic_editions')->where('code', 'SOLO')->value('id');
            $multiEditionId = DB::table('clinic_editions')->where('code', 'MULTI_CLINIC')->value('id');

            if (! $soloEditionId) {
                return;
            }

            // 1. 套餐与版本（单店轻享版 / 标准版 / 旗舰智能版 + 保留历史年付套餐）
            $planDefs = [
                [
                    'code' => 'SOLO_LITE',
                    'name' => '桂诊云诊所管家 · 轻享单店版',
                    'price_cents' => 98000,
                    'duration_months' => 12,
                    'status' => 1,
                    'description' => '面向社区个体诊所的基础数字化方案，涵盖挂号接诊、患者档案与基础收费。',
                    'features' => ['CORE', 'WORKFORCE', 'SETTINGS', 'AUDIT', 'PATIENT', 'CLINICAL', 'FINANCE'],
                ],
                [
                    'code' => 'SOLO_STANDARD',
                    'name' => '桂诊云诊所管家 · 标准成长版',
                    'price_cents' => 198000,
                    'duration_months' => 12,
                    'status' => 1,
                    'description' => '覆盖门诊诊疗、药房发药、效期库存、财务对账全闭环，适合成长期全科及专科诊所。',
                    'features' => ['CORE', 'WORKFORCE', 'SETTINGS', 'AUDIT', 'PATIENT', 'CLINICAL', 'PHARMACY', 'INVENTORY', 'FINANCE'],
                ],
                [
                    'code' => 'SOLO_PRO',
                    'name' => '桂诊云诊所管家 · 旗舰智能版',
                    'price_cents' => 368000,
                    'duration_months' => 12,
                    'status' => 1,
                    'description' => '全模块开放含经营分析报表、智能辅助诊疗与全周期慢病随访，助力诊所精细化增长。',
                    'features' => ['CORE', 'WORKFORCE', 'SETTINGS', 'AUDIT', 'PATIENT', 'CLINICAL', 'PHARMACY', 'INVENTORY', 'FINANCE', 'REPORTS'],
                ],
            ];

            // 激活原有单店年付套餐以便演示完整列表
            DB::table('platform_plans')->where('code', 'SOLO_ANNUAL')->update([
                'name' => '桂诊云诊所管家 · 经典年付版',
                'annual_price_cents' => 240000,
                'status' => 1,
                'updated_at' => $now,
            ]);
            $soloAnnualPlanId = DB::table('platform_plans')->where('code', 'SOLO_ANNUAL')->value('id');
            if ($soloAnnualPlanId) {
                DB::table('platform_plan_versions')
                    ->where('plan_id', $soloAnnualPlanId)
                    ->where('version', 1)
                    ->update([
                        'name' => '桂诊云诊所管家 · 经典年付版',
                        'description' => '早期标准年付授权方案，支持门诊、药房、库存、收费与报表完整业务。',
                        'price_cents' => 240000,
                        'updated_at' => $now,
                    ]);
            }

            $planIds = [];
            $planVersionIds = [];
            foreach ($planDefs as $def) {
                $planId = DB::table('platform_plans')->where('code', $def['code'])->value('id');
                if (! $planId) {
                    $planId = DB::table('platform_plans')->insertGetId([
                        'edition_id' => $soloEditionId,
                        'code' => $def['code'],
                        'name' => $def['name'],
                        'annual_price_cents' => $def['price_cents'],
                        'currency' => 'CNY',
                        'status' => $def['status'],
                        'created_at' => $now->copy()->subMonths(5),
                        'updated_at' => $now,
                    ]);
                } else {
                    DB::table('platform_plans')->where('id', $planId)->update([
                        'name' => $def['name'],
                        'annual_price_cents' => $def['price_cents'],
                        'status' => $def['status'],
                        'updated_at' => $now,
                    ]);
                }
                $planIds[$def['code']] = $planId;

                // V1 历史版本
                $v1Exists = DB::table('platform_plan_versions')
                    ->where('plan_id', $planId)
                    ->where('version', 1)
                    ->exists();
                if (! $v1Exists) {
                    DB::table('platform_plan_versions')->insert([
                        'plan_id' => $planId,
                        'version' => 1,
                        'name' => $def['name'],
                        'description' => $def['description'],
                        'price_cents' => max(0, $def['price_cents'] - 20000),
                        'duration_months' => $def['duration_months'],
                        'feature_codes' => json_encode(array_slice($def['features'], 0, max(5, count($def['features']) - 1)), JSON_UNESCAPED_UNICODE),
                        'created_at' => $now->copy()->subMonths(5),
                        'updated_at' => $now->copy()->subMonths(5),
                    ]);
                }

                // V2 最新版本
                $v2Id = DB::table('platform_plan_versions')
                    ->where('plan_id', $planId)
                    ->where('version', 2)
                    ->value('id');
                if (! $v2Id) {
                    $v2Id = DB::table('platform_plan_versions')->insertGetId([
                        'plan_id' => $planId,
                        'version' => 2,
                        'name' => $def['name'],
                        'description' => $def['description'],
                        'price_cents' => $def['price_cents'],
                        'duration_months' => $def['duration_months'],
                        'feature_codes' => json_encode($def['features'], JSON_UNESCAPED_UNICODE),
                        'created_at' => $now->copy()->subMonths(2),
                        'updated_at' => $now->copy()->subMonths(2),
                    ]);
                }
                $planVersionIds[$def['code']] = $v2Id;
            }

            // 2. 6 家虚构广西演示诊所（覆盖有效/试用/7天内临期/30天内临期/已到期/已暂停+人工只读，不动初始诊所 id=1）
            $demoClinics = [
                [
                    'code' => 'GX-NN-002',
                    'username' => 'demo_owner_xinglin',
                    'real_name' => '韦明远',
                    'phone' => '13877110201',
                    'clinic_name' => '青秀杏林综合诊所',
                    'address' => '广西南宁市青秀区民族大道136号（演示地址）',
                    'plan_code' => 'SOLO_PRO',
                    'source' => 'paid',
                    'status' => 1,
                    'service_status' => 'active',
                    'lock_reason' => null,
                    'starts_at' => $now->copy()->subMonths(4),
                    'expires_at' => $now->copy()->addMonths(8),
                    'license' => '91450103MA5DEMO002',
                    'audit_status' => 2,
                ],
                [
                    'code' => 'GX-NN-003',
                    'username' => 'demo_owner_renhe',
                    'real_name' => '覃秀兰',
                    'phone' => '13977110302',
                    'clinic_name' => '良庆仁和中医馆',
                    'address' => '广西南宁市良庆区五象大道399号（演示地址）',
                    'plan_code' => 'SOLO_STANDARD',
                    'source' => 'paid',
                    'status' => 1,
                    'service_status' => 'active',
                    'lock_reason' => null,
                    'starts_at' => $now->copy()->subMonths(11)->subDays(25),
                    'expires_at' => $now->copy()->addDays(5),
                    'license' => '91450108MA5DEMO003',
                    'audit_status' => 2,
                ],
                [
                    'code' => 'GX-NN-004',
                    'username' => 'demo_owner_kangning',
                    'real_name' => '黄志强',
                    'phone' => '13777110403',
                    'clinic_name' => '西乡塘康宁内科诊所',
                    'address' => '广西南宁市西乡塘区大学东路108号（演示地址）',
                    'plan_code' => 'SOLO_STANDARD',
                    'source' => 'trial',
                    'status' => 1,
                    'service_status' => 'active',
                    'lock_reason' => null,
                    'starts_at' => $now->copy()->subDays(12),
                    'expires_at' => $now->copy()->addDays(18),
                    'license' => '91450107MA5DEMO004',
                    'audit_status' => 1,
                ],
                [
                    'code' => 'GX-NN-005',
                    'username' => 'demo_owner_mingde',
                    'real_name' => '陆婉清',
                    'phone' => '13677110504',
                    'clinic_name' => '江南明德儿科诊所',
                    'address' => '广西南宁市江南区星光大道68号（演示地址）',
                    'plan_code' => 'SOLO_PRO',
                    'source' => 'paid',
                    'status' => 1,
                    'service_status' => 'active',
                    'lock_reason' => null,
                    'starts_at' => $now->copy()->subMonths(11)->subDays(8),
                    'expires_at' => $now->copy()->addDays(22),
                    'license' => '91450105MA5DEMO005',
                    'audit_status' => 2,
                ],
                [
                    'code' => 'GX-NN-006',
                    'username' => 'demo_owner_boai',
                    'real_name' => '梁国栋',
                    'phone' => '13577110605',
                    'clinic_name' => '兴宁博爱口腔门诊',
                    'address' => '广西南宁市兴宁区朝阳路52号（演示地址）',
                    'plan_code' => 'SOLO_LITE',
                    'source' => 'paid',
                    'status' => 1,
                    'service_status' => 'active',
                    'lock_reason' => null,
                    'starts_at' => $now->copy()->subMonths(12)->subDays(10),
                    'expires_at' => $now->copy()->subDays(10),
                    'license' => '91450102MA5DEMO006',
                    'audit_status' => 2,
                ],
                [
                    'code' => 'GX-NN-007',
                    'username' => 'demo_owner_jishi',
                    'real_name' => '莫建华',
                    'phone' => '15877110706',
                    'clinic_name' => '邕宁济世全科诊所',
                    'address' => '广西南宁市邕宁区龙岗大道21号（演示地址）',
                    'plan_code' => 'SOLO_LITE',
                    'source' => 'manual',
                    'status' => 0,
                    'service_status' => 'read_only',
                    'lock_reason' => '营业执照年检资料待补交，暂设为只读模式等待复核。',
                    'starts_at' => $now->copy()->subMonths(3),
                    'expires_at' => $now->copy()->addMonths(9),
                    'license' => '91450109MA5DEMO007',
                    'audit_status' => 3,
                ],
            ];

            $demoOrgIds = [];
            $demoUserIds = [];
            foreach ($demoClinics as $item) {
                $userId = DB::table('users')->where('username', $item['username'])->value('id');
                if (! $userId) {
                    $userId = DB::table('users')->insertGetId([
                        'username' => $item['username'],
                        'password' => Hash::make('Demo@123456'),
                        'real_name' => $item['real_name'],
                        'phone' => $item['phone'],
                        'status' => 1,
                        'created_at' => $item['starts_at'],
                        'updated_at' => $now,
                    ]);
                }
                $demoUserIds[$item['code']] = $userId;

                $orgId = DB::table('organizations')->where('name', $item['clinic_name'])->value('id');
                if (! $orgId) {
                    $orgId = DB::table('organizations')->insertGetId([
                        'name' => $item['clinic_name'],
                        'owner_user_id' => $userId,
                        'max_clinics' => 1,
                        'status' => 1,
                        'service_status' => $item['service_status'],
                        'service_lock_reason' => $item['lock_reason'],
                        'service_locked_at' => $item['service_status'] === 'read_only' ? $now->copy()->subDays(4) : null,
                        'service_locked_by' => $item['service_status'] === 'read_only' ? $superId : null,
                        'created_at' => $item['starts_at'],
                        'updated_at' => $now,
                    ]);
                }

                $clinicId = DB::table('clinic_infos')->where('clinic_code', $item['code'])->value('id');
                if (! $clinicId) {
                    $clinicId = DB::table('clinic_infos')->insertGetId([
                        'organization_id' => $orgId,
                        'name' => $item['clinic_name'],
                        'address' => $item['address'],
                        'phone' => $item['phone'],
                        'clinic_code' => $item['code'],
                        'principal_id' => $userId,
                        'license' => $item['license'],
                        'audit_status' => $item['audit_status'],
                        'audit_user_id' => $item['audit_status'] >= 2 ? $superId : null,
                        'audit_time' => $item['audit_status'] >= 2 ? $item['starts_at']->copy()->addHours(2) : null,
                        'audit_remark' => $item['audit_status'] === 3 ? '请补充最新年检页扫描件' : ($item['audit_status'] === 2 ? '证照齐全，审核通过' : null),
                        'status' => 3,
                        'created_at' => $item['starts_at'],
                        'updated_at' => $now,
                    ]);
                }
                DB::table('organizations')->where('id', $orgId)->update(['primary_clinic_id' => $clinicId]);

                $planDef = collect($planDefs)->firstWhere('code', $item['plan_code']);
                $subExists = DB::table('organization_subscriptions')->where('organization_id', $orgId)->exists();
                if (! $subExists) {
                    DB::table('organization_subscriptions')->insert([
                        'organization_id' => $orgId,
                        'edition_id' => $soloEditionId,
                        'plan_version_id' => $planVersionIds[$item['plan_code']],
                        'feature_codes' => json_encode($planDef['features'], JSON_UNESCAPED_UNICODE),
                        'max_clinics' => 1,
                        'starts_at' => $item['starts_at'],
                        'expires_at' => $item['expires_at'],
                        'status' => $item['status'],
                        'source' => $item['source'],
                        'granted_by' => $superId,
                        'created_at' => $item['starts_at'],
                        'updated_at' => $now,
                    ]);
                }

                $demoOrgIds[$item['code']] = $orgId;
            }

            // 3. 临时功能授权演示记录（给西乡塘康宁内科诊所临时开放经营报表）
            $reportsFeatureId = DB::table('clinic_features')->where('code', 'REPORTS')->value('id');
            if ($reportsFeatureId && isset($demoOrgIds['GX-NN-004'])) {
                $grantExists = DB::table('organization_feature_grants')
                    ->where('organization_id', $demoOrgIds['GX-NN-004'])
                    ->where('feature_id', $reportsFeatureId)
                    ->exists();
                if (! $grantExists) {
                    DB::table('organization_feature_grants')->insert([
                        'organization_id' => $demoOrgIds['GX-NN-004'],
                        'feature_id' => $reportsFeatureId,
                        'starts_at' => $now->copy()->subDays(5),
                        'expires_at' => $now->copy()->addDays(15),
                        'reason' => '客户试用期内申请体验经营报表分析模块，定向开放 20 天评估。',
                        'granted_by' => $superId,
                        'created_at' => $now->copy()->subDays(5),
                        'updated_at' => $now->copy()->subDays(5),
                    ]);
                }
            }

            // 4. 诊所入驻申请（2 待审核 / 1 已通过 / 1 已驳回）
            $appDefs = [
                [
                    'username' => 'apply_demo_qinghe',
                    'real_name' => '周子昂',
                    'phone' => '13877128801',
                    'clinic_name' => '武鸣清和中西医结合诊所',
                    'clinic_address' => '广西南宁市武鸣区标营路19号（演示地址）',
                    'status' => 0,
                    'remark' => null,
                    'created_at' => $now->copy()->subHours(6),
                ],
                [
                    'username' => 'apply_demo_yikang',
                    'real_name' => '陈思颖',
                    'phone' => '13977128802',
                    'clinic_name' => '柳北益康社区全科诊所',
                    'clinic_address' => '广西柳州市柳北区跃进路74号（演示地址）',
                    'status' => 0,
                    'remark' => null,
                    'created_at' => $now->copy()->subDays(1)->subHours(3),
                ],
                [
                    'username' => 'apply_demo_guilin',
                    'real_name' => '唐景明',
                    'phone' => '13777128803',
                    'clinic_name' => '象山惠民中医诊所',
                    'clinic_address' => '广西桂林市象山区中山中路45号（演示地址）',
                    'status' => 1,
                    'remark' => '资料核验无误，已批准开通 1 个月标准版试用授权。',
                    'created_at' => $now->copy()->subDays(12),
                ],
                [
                    'username' => 'apply_demo_rejected',
                    'real_name' => '林致远',
                    'phone' => '13677128804',
                    'clinic_name' => '高新测试医疗站',
                    'clinic_address' => '广西南宁市高新区火炬路1号（演示地址）',
                    'status' => 2,
                    'remark' => '诊所名称与医疗机构执业许可证信息不一致，请核对后重新提交。',
                    'created_at' => $now->copy()->subDays(18),
                ],
            ];

            foreach ($appDefs as $app) {
                $appUserId = DB::table('users')->where('username', $app['username'])->value('id');
                if (! $appUserId) {
                    $appUserId = DB::table('users')->insertGetId([
                        'username' => $app['username'],
                        'password' => Hash::make('Demo@123456'),
                        'real_name' => $app['real_name'],
                        'phone' => $app['phone'],
                        'status' => $app['status'] === 1 ? 1 : 0,
                        'created_at' => $app['created_at'],
                        'updated_at' => $now,
                    ]);
                }

                $exists = DB::table('clinic_registration_applications')
                    ->where('user_id', $appUserId)
                    ->where('clinic_name', $app['clinic_name'])
                    ->exists();
                if (! $exists) {
                    DB::table('clinic_registration_applications')->insert([
                        'user_id' => $appUserId,
                        'clinic_name' => $app['clinic_name'],
                        'clinic_phone' => $app['phone'],
                        'clinic_address' => $app['clinic_address'],
                        'status' => $app['status'],
                        'reviewed_by' => $app['status'] === 0 ? null : $superId,
                        'reviewed_at' => $app['status'] === 0 ? null : $app['created_at']->copy()->addHours(4),
                        'review_remark' => $app['remark'],
                        'created_at' => $app['created_at'],
                        'updated_at' => $now,
                    ]);
                }
            }

            // 5. 优惠券
            $couponDefs = [
                [
                    'code' => 'GUILIN2026',
                    'name' => '广西基层诊所数字化补贴券',
                    'discount_type' => 'fixed',
                    'discount_value' => 30000,
                    'usage_limit' => 50,
                    'used_count' => 8,
                    'starts_at' => $now->copy()->subMonths(3),
                    'expires_at' => $now->copy()->addMonths(6),
                    'status' => 1,
                ],
                [
                    'code' => 'RENEW88',
                    'name' => '老客户年付续费 88 折专属券',
                    'discount_type' => 'percent',
                    'discount_value' => 8800,
                    'usage_limit' => 100,
                    'used_count' => 14,
                    'starts_at' => $now->copy()->subMonths(2),
                    'expires_at' => $now->copy()->addMonths(10),
                    'status' => 1,
                ],
                [
                    'code' => 'SPRING500',
                    'name' => '春季入驻直减 500 元活动券',
                    'discount_type' => 'fixed',
                    'discount_value' => 50000,
                    'usage_limit' => 20,
                    'used_count' => 20,
                    'starts_at' => $now->copy()->subMonths(6),
                    'expires_at' => $now->copy()->subMonths(1),
                    'status' => 0,
                ],
            ];
            foreach ($couponDefs as $coupon) {
                if (! DB::table('platform_coupons')->where('code', $coupon['code'])->exists()) {
                    DB::table('platform_coupons')->insert(array_merge($coupon, [
                        'created_at' => $coupon['starts_at'],
                        'updated_at' => $now,
                    ]));
                }
            }

            // 6. 商业订单、支付、退款、发票（分布在近 6 个月，撑起真实营收趋势图）
            $orderDefs = [
                [
                    'order_no' => 'GZY20260701001',
                    'org_code' => 'GX-NN-006',
                    'plan_code' => 'SOLO_LITE',
                    'type' => 'renewal',
                    'status' => 'paid',
                    'original' => 98000,
                    'discount' => 0,
                    'payable' => 98000,
                    'months_ago' => 5,
                ],
                [
                    'order_no' => 'GZY20260801002',
                    'org_code' => 'GX-NN-002',
                    'plan_code' => 'SOLO_PRO',
                    'type' => 'renewal',
                    'status' => 'paid',
                    'original' => 368000,
                    'discount' => 30000,
                    'payable' => 338000,
                    'months_ago' => 4,
                ],
                [
                    'order_no' => 'GZY20260901003',
                    'org_code' => 'GX-NN-003',
                    'plan_code' => 'SOLO_STANDARD',
                    'type' => 'renewal',
                    'status' => 'paid',
                    'original' => 198000,
                    'discount' => 0,
                    'payable' => 198000,
                    'months_ago' => 3,
                ],
                [
                    'order_no' => 'GZY20261001004',
                    'org_code' => 'GX-NN-005',
                    'plan_code' => 'SOLO_PRO',
                    'type' => 'upgrade',
                    'status' => 'paid',
                    'original' => 368000,
                    'discount' => 20000,
                    'payable' => 348000,
                    'months_ago' => 2,
                ],
                [
                    'order_no' => 'GZY20261101005',
                    'org_code' => 'GX-NN-002',
                    'plan_code' => 'SOLO_PRO',
                    'type' => 'renewal',
                    'status' => 'paid',
                    'original' => 368000,
                    'discount' => 0,
                    'payable' => 368000,
                    'months_ago' => 1,
                ],
                [
                    'order_no' => 'GZY20261201006',
                    'org_code' => 'GX-NN-005',
                    'plan_code' => 'SOLO_PRO',
                    'type' => 'renewal',
                    'status' => 'paid',
                    'original' => 368000,
                    'discount' => 30000,
                    'payable' => 338000,
                    'months_ago' => 0,
                ],
                [
                    'order_no' => 'GZY20261205007',
                    'org_code' => 'GX-NN-003',
                    'plan_code' => 'SOLO_STANDARD',
                    'type' => 'renewal',
                    'status' => 'pending',
                    'original' => 198000,
                    'discount' => 0,
                    'payable' => 198000,
                    'months_ago' => 0,
                ],
            ];

            $orderIds = [];
            $paymentIds = [];
            foreach ($orderDefs as $o) {
                $orgId = $demoOrgIds[$o['org_code']] ?? null;
                $userId = $demoUserIds[$o['org_code']] ?? $superId;
                $planId = $planIds[$o['plan_code']] ?? null;
                if (! $orgId || ! $planId) {
                    continue;
                }
                $createdAt = $o['months_ago'] === 0
                    ? $now->copy()->subDays(2)
                    : $now->copy()->subMonthsNoOverflow($o['months_ago'])->startOfMonth()->addDays(11);

                $orderId = DB::table('platform_orders')->where('order_no', $o['order_no'])->value('id');
                if (! $orderId) {
                    $orderId = DB::table('platform_orders')->insertGetId([
                        'order_no' => $o['order_no'],
                        'organization_id' => $orgId,
                        'created_by' => $userId,
                        'plan_id' => $planId,
                        'edition_id' => $soloEditionId,
                        'order_type' => $o['type'],
                        'status' => $o['status'],
                        'original_amount_cents' => $o['original'],
                        'discount_amount_cents' => $o['discount'],
                        'payable_amount_cents' => $o['payable'],
                        'currency' => 'CNY',
                        'service_starts_at' => $createdAt,
                        'service_expires_at' => $createdAt->copy()->addYear(),
                        'max_clinics' => 1,
                        'price_snapshot' => json_encode([
                            'plan_code' => $o['plan_code'],
                            'plan_version_id' => $planVersionIds[$o['plan_code']],
                            'annual_price_cents' => $o['original'],
                        ], JSON_UNESCAPED_UNICODE),
                        'payment_expires_at' => $createdAt->copy()->addHours(24),
                        'paid_at' => $o['status'] === 'paid' ? $createdAt->copy()->addMinutes(12) : null,
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ]);
                }
                $orderIds[$o['order_no']] = $orderId;

                $paymentId = DB::table('platform_payments')->where('order_id', $orderId)->value('id');
                if (! $paymentId) {
                    $paymentId = DB::table('platform_payments')->insertGetId([
                        'order_id' => $orderId,
                        'channel' => 'wechat_native',
                        'out_trade_no' => $o['order_no'],
                        'provider_transaction_id' => $o['status'] === 'paid' ? 'WX'.$o['order_no'] : null,
                        'status' => $o['status'] === 'paid' ? 'paid' : 'pending',
                        'amount_cents' => $o['payable'],
                        'notified_at' => $o['status'] === 'paid' ? $createdAt->copy()->addMinutes(12) : null,
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ]);
                }
                $paymentIds[$o['order_no']] = $paymentId;
            }

            // 发票记录（1 待开票 + 1 已开具）
            if (isset($orderIds['GZY20261201006']) && ! DB::table('platform_invoices')->where('order_id', $orderIds['GZY20261201006'])->exists()) {
                DB::table('platform_invoices')->insert([
                    'order_id' => $orderIds['GZY20261201006'],
                    'organization_id' => $demoOrgIds['GX-NN-005'],
                    'requested_by' => $demoUserIds['GX-NN-005'],
                    'provider' => 'nuonuo',
                    'status' => 'pending',
                    'amount_cents' => 338000,
                    'profile_snapshot' => json_encode([
                        'title' => '南宁市江南明德儿科诊所有限公司',
                        'tax_no' => '91450105MA5DEMO005',
                        'email' => 'finance@mingde-demo.example',
                    ], JSON_UNESCAPED_UNICODE),
                    'created_at' => $now->copy()->subDays(1),
                    'updated_at' => $now->copy()->subDays(1),
                ]);
            }
            if (isset($orderIds['GZY20261101005']) && ! DB::table('platform_invoices')->where('order_id', $orderIds['GZY20261101005'])->exists()) {
                DB::table('platform_invoices')->insert([
                    'order_id' => $orderIds['GZY20261101005'],
                    'organization_id' => $demoOrgIds['GX-NN-002'],
                    'requested_by' => $demoUserIds['GX-NN-002'],
                    'provider' => 'nuonuo',
                    'provider_invoice_id' => 'NN202611019988',
                    'status' => 'issued',
                    'amount_cents' => 368000,
                    'profile_snapshot' => json_encode([
                        'title' => '南宁市青秀杏林综合诊所',
                        'tax_no' => '91450103MA5DEMO002',
                        'email' => 'billing@xinglin-demo.example',
                    ], JSON_UNESCAPED_UNICODE),
                    'issued_at' => $now->copy()->subDays(22),
                    'created_at' => $now->copy()->subDays(23),
                    'updated_at' => $now->copy()->subDays(22),
                ]);
            }

            // 退款记录（1 条已成功差价退款演示）
            if (isset($orderIds['GZY20260701001']) && ! DB::table('platform_refunds')->where('refund_no', 'RF20260715001')->exists()) {
                DB::table('platform_refunds')->insert([
                    'refund_no' => 'RF20260715001',
                    'order_id' => $orderIds['GZY20260701001'],
                    'payment_id' => $paymentIds['GZY20260701001'],
                    'requested_by' => $superId,
                    'provider_refund_id' => 'WXRF20260715001',
                    'status' => 'success',
                    'amount_cents' => 10000,
                    'reason' => '客户补享新入驻补贴活动，原路退回差价 100 元。',
                    'notified_at' => $now->copy()->subMonths(4)->addDays(3),
                    'created_at' => $now->copy()->subMonths(4)->addDays(2),
                    'updated_at' => $now->copy()->subMonths(4)->addDays(3),
                ]);
            }

            // 升级申请（1 条待审核演示）
            if ($multiEditionId && isset($demoOrgIds['GX-NN-002']) && ! DB::table('platform_upgrade_requests')->where('organization_id', $demoOrgIds['GX-NN-002'])->exists()) {
                DB::table('platform_upgrade_requests')->insert([
                    'organization_id' => $demoOrgIds['GX-NN-002'],
                    'requested_by' => $demoUserIds['GX-NN-002'],
                    'from_edition_id' => $soloEditionId,
                    'to_edition_id' => $multiEditionId,
                    'status' => 'pending',
                    'created_at' => $now->copy()->subDays(2),
                    'updated_at' => $now->copy()->subDays(2),
                ]);
            }

            // 7. 客户工单与多轮对话（4 条：open / processing / resolved）
            $ticketDefs = [
                [
                    'ticket_no' => 'TK20261207001',
                    'org_code' => 'GX-NN-003',
                    'subject' => '续费电子发票抬头变更与年付续期咨询',
                    'category' => 'billing',
                    'priority' => 'high',
                    'status' => 'open',
                    'created_at' => $now->copy()->subHours(3),
                    'messages' => [
                        ['from' => 'owner', 'content' => '您好，我们诊所还有 5 天到期，准备续费一年标准成长版。近期公司抬头变更为“广西南宁良庆仁和中医馆有限公司”，请问如何在开票前修改？', 'offset_min' => 0],
                    ],
                ],
                [
                    'ticket_no' => 'TK20261206002',
                    'org_code' => 'GX-NN-004',
                    'subject' => '申请延长经营报表模块试用期并咨询旗舰版差价',
                    'category' => 'subscription',
                    'priority' => 'normal',
                    'status' => 'processing',
                    'created_at' => $now->copy()->subDays(1)->subHours(5),
                    'messages' => [
                        ['from' => 'owner', 'content' => '试用了临时开放的经营报表功能，医生绩效与药品消耗统计非常实用。请问如果本月升级旗舰智能版，是否可以使用广西补贴优惠券？', 'offset_min' => 0],
                        ['from' => 'super', 'content' => '您好！试用期转正式旗舰智能版支持叠加使用 GUILIN2026 补贴券立减 300 元，我们已为您备注跟进，确认后可直接发起续费或联系我们调整套餐。', 'offset_min' => 45],
                        ['from' => 'owner', 'content' => '太好了，我和合伙人沟通一下明天确认下单！', 'offset_min' => 110],
                    ],
                ],
                [
                    'ticket_no' => 'TK20261204003',
                    'org_code' => 'GX-NN-007',
                    'subject' => '已重新扫描营业执照年检页，申请解除人工只读',
                    'category' => 'compliance',
                    'priority' => 'urgent',
                    'status' => 'open',
                    'created_at' => $now->copy()->subHours(8),
                    'messages' => [
                        ['from' => 'owner', 'content' => '平台老师您好，最新年度检验合格的营业执照原件扫描件已备好，麻烦协助更新资质审核并恢复我们诊所的正常写入权限，感谢！', 'offset_min' => 0],
                    ],
                ],
                [
                    'ticket_no' => 'TK20261129004',
                    'org_code' => 'GX-NN-002',
                    'subject' => '医保药品目录编码导入格式确认',
                    'category' => 'technical',
                    'priority' => 'low',
                    'status' => 'resolved',
                    'created_at' => $now->copy()->subDays(8),
                    'messages' => [
                        ['from' => 'owner', 'content' => '请问系统里批量维护医保编码时，国家医保 27 位编码是否需要去除前后空格？', 'offset_min' => 0],
                        ['from' => 'super', 'content' => '系统导入接口会自动去除首尾空格并校验 27 位格式，导入完成后即可在处方收费单中自动带出。', 'offset_min' => 30],
                    ],
                ],
            ];

            foreach ($ticketDefs as $t) {
                $orgId = $demoOrgIds[$t['org_code']] ?? null;
                $ownerId = $demoUserIds[$t['org_code']] ?? null;
                if (! $orgId || ! $ownerId) {
                    continue;
                }
                if (DB::table('platform_support_tickets')->where('ticket_no', $t['ticket_no'])->exists()) {
                    continue;
                }
                $ticketId = DB::table('platform_support_tickets')->insertGetId([
                    'ticket_no' => $t['ticket_no'],
                    'organization_id' => $orgId,
                    'created_by' => $ownerId,
                    'subject' => $t['subject'],
                    'category' => $t['category'],
                    'priority' => $t['priority'],
                    'status' => $t['status'],
                    'assigned_to' => $t['status'] === 'open' ? null : $superId,
                    'resolved_at' => $t['status'] === 'resolved' ? $t['created_at']->copy()->addHours(2) : null,
                    'created_at' => $t['created_at'],
                    'updated_at' => $t['created_at']->copy()->addHours(2),
                ]);

                foreach ($t['messages'] as $msg) {
                    $msgTime = $t['created_at']->copy()->addMinutes($msg['offset_min']);
                    DB::table('platform_support_messages')->insert([
                        'ticket_id' => $ticketId,
                        'user_id' => $msg['from'] === 'super' ? $superId : $ownerId,
                        'content' => $msg['content'],
                        'created_at' => $msgTime,
                        'updated_at' => $msgTime,
                    ]);
                }
            }

            // 8. 平台系统公告
            $announcementDefs = [
                [
                    'title' => '桂诊云诊所管家 V2.6 升级公告：AI 身边医生咨询接管与药房拆零发药全面上线',
                    'content' => '各位诊所负责人您好：桂诊云诊所管家平台已完成 V2.6 版本平滑升级，新增患者端 AI 问诊红牌预警接管、拆零药品精准库存扣减与电子处方合规校验能力，升级过程零停机。',
                    'audience_type' => 'all',
                    'status' => 'published',
                    'published_at' => $now->copy()->subDays(3),
                ],
                [
                    'title' => '关于 2026 年度诊所营业执照与执业许可证线上年审核验提醒',
                    'content' => '请各入驻诊所在证照年检更新后 15 个工作日内联系平台运营团队更新电子档案，确保医保接口与患者端展示资质持续有效。',
                    'audience_type' => 'all',
                    'status' => 'published',
                    'published_at' => $now->copy()->subDays(14),
                ],
                [
                    'title' => '旗舰智能版新增《季度门诊结构与复诊率分析》报表模板',
                    'content' => '旗舰智能版客户现已在“经营报表”模块免费解锁复诊留存分析与医生工作量对比图表，欢迎前往体验并反馈建议。',
                    'audience_type' => 'edition',
                    'status' => 'published',
                    'published_at' => $now->copy()->subDays(26),
                ],
            ];
            foreach ($announcementDefs as $ann) {
                if (! DB::table('platform_announcements')->where('title', $ann['title'])->exists()) {
                    DB::table('platform_announcements')->insert([
                        'title' => $ann['title'],
                        'content' => $ann['content'],
                        'audience_type' => $ann['audience_type'],
                        'status' => $ann['status'],
                        'published_by' => $superId,
                        'published_at' => $ann['published_at'],
                        'created_at' => $ann['published_at'],
                        'updated_at' => $ann['published_at'],
                    ]);
                }
            }

            // 9. 客户跟进 CRM 备注
            $noteDefs = [
                [
                    'org_code' => 'GX-NN-003',
                    'stage' => 'renewal',
                    'content' => '电话回访覃医生，诊所对标准成长版满意，计划本周五前完成年付续期并申请新抬头发票。',
                    'next_contact_at' => $now->copy()->addDays(2),
                    'created_at' => $now->copy()->subDays(1),
                ],
                [
                    'org_code' => 'GX-NN-004',
                    'stage' => 'onboarding',
                    'content' => '协助完成医师排班与常用药品入库培训，已临时开通经营报表供评估升级旗舰版。',
                    'next_contact_at' => $now->copy()->addDays(5),
                    'created_at' => $now->copy()->subDays(4),
                ],
                [
                    'org_code' => 'GX-NN-005',
                    'stage' => 'renewal',
                    'content' => '已发送 30 天到期续费提醒，客户反馈下周安排财务对公付款。',
                    'next_contact_at' => $now->copy()->addDays(7),
                    'created_at' => $now->copy()->subDays(3),
                ],
                [
                    'org_code' => 'GX-NN-007',
                    'stage' => 'compliance',
                    'content' => '营业执照年检页缺失，已临时设为人工只读并电话通知莫医生补充电子扫描件。',
                    'next_contact_at' => $now->copy()->addDays(1),
                    'created_at' => $now->copy()->subDays(4),
                ],
            ];
            foreach ($noteDefs as $note) {
                $orgId = $demoOrgIds[$note['org_code']] ?? null;
                if (! $orgId) {
                    continue;
                }
                if (! DB::table('platform_customer_notes')->where('organization_id', $orgId)->where('content', $note['content'])->exists()) {
                    DB::table('platform_customer_notes')->insert([
                        'organization_id' => $orgId,
                        'created_by' => $superId,
                        'stage' => $note['stage'],
                        'content' => $note['content'],
                        'next_contact_at' => $note['next_contact_at'],
                        'created_at' => $note['created_at'],
                        'updated_at' => $note['created_at'],
                    ]);
                }
            }

            // 10. 订阅授权审计事件（覆盖近几个月与最近动态）
            if (DB::table('platform_subscription_events')->count() === 0) {
                $eventSeeds = [
                    [
                        'org_id' => null,
                        'type' => 'plan_publish',
                        'source_type' => 'plan',
                        'before' => ['version' => 1, 'name' => '桂诊云诊所管家 · 旗舰智能版', 'price_cents' => 348000, 'duration_months' => 12],
                        'after' => ['version' => 2, 'name' => '桂诊云诊所管家 · 旗舰智能版', 'price_cents' => 368000, 'duration_months' => 12, 'feature_codes' => $planDefs[2]['features']],
                        'reason' => '发布 V2 旗舰智能版，纳入经营报表与全周期随访能力。',
                        'at' => $now->copy()->subMonths(2)->addDays(2),
                    ],
                    [
                        'org_id' => $demoOrgIds['GX-NN-002'],
                        'type' => 'renewal_paid',
                        'source_type' => 'platform',
                        'before' => ['status' => 1, 'source' => 'paid', 'expires_at' => $now->copy()->subMonths(4)->toDateTimeString()],
                        'after' => ['status' => 1, 'source' => 'paid', 'expires_at' => $now->copy()->addMonths(8)->toDateTimeString()],
                        'reason' => '客户微信扫码完成旗舰智能版年付续期（订单 GZY20260801002）。',
                        'at' => $now->copy()->subMonths(4),
                    ],
                    [
                        'org_id' => $demoOrgIds['GX-NN-005'],
                        'type' => 'switch',
                        'source_type' => 'platform',
                        'before' => ['plan_version_id' => $planVersionIds['SOLO_STANDARD'], 'feature_codes' => $planDefs[1]['features']],
                        'after' => ['plan_version_id' => $planVersionIds['SOLO_PRO'], 'feature_codes' => $planDefs[2]['features']],
                        'reason' => '江南明德儿科诊所升级至旗舰智能版 V2，保留原服务到期日。',
                        'at' => $now->copy()->subMonths(2)->addDays(10),
                    ],
                    [
                        'org_id' => $demoOrgIds['GX-NN-004'],
                        'type' => 'trial_granted',
                        'source_type' => 'platform',
                        'before' => null,
                        'after' => ['source' => 'trial', 'status' => 1, 'trial_months' => 1, 'expires_at' => $now->copy()->addDays(18)->toDateTimeString()],
                        'reason' => '西乡塘康宁内科诊所入驻审核通过，发放 1 个月标准成长版试用授权。',
                        'at' => $now->copy()->subDays(12),
                    ],
                    [
                        'org_id' => $demoOrgIds['GX-NN-004'],
                        'type' => 'feature_grant',
                        'source_type' => 'platform',
                        'before' => null,
                        'after' => ['feature_code' => 'REPORTS', 'starts_at' => $now->copy()->subDays(5)->toDateTimeString(), 'expires_at' => $now->copy()->addDays(15)->toDateTimeString()],
                        'reason' => '客户试用期内申请体验经营报表分析模块，定向开放 20 天评估。',
                        'at' => $now->copy()->subDays(5),
                    ],
                    [
                        'org_id' => $demoOrgIds['GX-NN-007'],
                        'type' => 'service_status',
                        'source_type' => 'platform',
                        'before' => ['service_status' => 'active', 'service_lock_reason' => null],
                        'after' => ['service_status' => 'read_only', 'service_lock_reason' => '营业执照年检资料待补交，暂设为只读模式等待复核。'],
                        'reason' => '合规巡检发现营业执照年检资料待补交，设为人工只读。',
                        'at' => $now->copy()->subDays(4),
                    ],
                    [
                        'org_id' => $demoOrgIds['GX-NN-007'],
                        'type' => 'pause',
                        'source_type' => 'platform',
                        'before' => ['status' => 1],
                        'after' => ['status' => 0],
                        'reason' => '配合证照核验期间暂缓计费，暂停订阅。',
                        'at' => $now->copy()->subDays(4)->addMinutes(10),
                    ],
                    [
                        'org_id' => $demoOrgIds['GX-NN-003'],
                        'type' => 'reminder_record',
                        'source_type' => 'platform',
                        'before' => [],
                        'after' => [],
                        'reason' => '距到期仅剩 5 天，已致电负责人确认本周五前完成对公续费。',
                        'at' => $now->copy()->subDays(1),
                    ],
                ];

                foreach ($eventSeeds as $ev) {
                    DB::table('platform_subscription_events')->insert([
                        'organization_id' => $ev['org_id'],
                        'actor_id' => $superId,
                        'event_type' => $ev['type'],
                        'source_type' => $ev['source_type'],
                        'before_snapshot' => $ev['before'] === null ? null : json_encode($ev['before'], JSON_UNESCAPED_UNICODE),
                        'after_snapshot' => json_encode($ev['after'], JSON_UNESCAPED_UNICODE),
                        'reason' => $ev['reason'],
                        'created_at' => $ev['at'],
                    ]);
                }
            }

            // 11. 平台安全操作日志演示记录
            if (DB::table('operation_logs')->where('workspace_type', 'platform')->count() === 0) {
                $opLogs = [
                    [
                        'perm_code' => 'PLATFORM_PLAN_MANAGE',
                        'description' => '发布套餐《桂诊云诊所管家 · 旗舰智能版》V2 版本，更新经营报表模块授权',
                        'ip' => '127.0.0.1',
                        'at' => $now->copy()->subDays(10),
                    ],
                    [
                        'perm_code' => 'PLATFORM_APPLICATION_REVIEW',
                        'description' => '审核通过《西乡塘康宁内科诊所》入驻申请并发放 1 个月试用期',
                        'ip' => '127.0.0.1',
                        'at' => $now->copy()->subDays(12),
                    ],
                    [
                        'perm_code' => 'PLATFORM_ORGANIZATION_STATUS',
                        'description' => '将《邕宁济世全科诊所》设为人工只读：营业执照年检资料待补交',
                        'ip' => '127.0.0.1',
                        'at' => $now->copy()->subDays(4),
                    ],
                    [
                        'perm_code' => 'PLATFORM_ANNOUNCEMENT_MANAGE',
                        'description' => '发布全平台系统公告《桂诊云诊所管家 V2.6 升级公告》',
                        'ip' => '127.0.0.1',
                        'at' => $now->copy()->subDays(3),
                    ],
                ];
                foreach ($opLogs as $log) {
                    DB::table('operation_logs')->insert([
                        'user_id' => $superId,
                        'clinic_id' => null,
                        'workspace_type' => 'platform',
                        'workspace_id' => 0,
                        'organization_id' => null,
                        'context_role_code' => 'SUPER',
                        'type' => 1,
                        'perm_code' => $log['perm_code'],
                        'description' => $log['description'],
                        'ip' => $log['ip'],
                        'operation_time' => $log['at'],
                        'created_at' => $log['at'],
                        'updated_at' => $log['at'],
                    ]);
                }
            }

            // 12. 平台定向消息推送历史记录（关联虚构演示诊所负责人，不打扰初始诊所 #1）
            if (DB::table('notifications')->where('sender_id', $superId)->count() === 0 && ! empty($demoUserIds)) {
                $demoUids = array_values($demoUserIds);
                $notifSeeds = [
                    [
                        'title' => '良庆仁和中医馆订阅 5 天到期续费提醒',
                        'content' => '您好，贵诊所当前「桂诊云诊所管家 · 标准成长版」将于 5 天后到期。为避免系统切换至历史只读影响接诊与发药，请提前完成续期并核对开票抬头。',
                        'level' => 'warning',
                        'target_type' => 'clinic',
                        'target_label' => '诊所：良庆仁和中医馆',
                        'clinic_code' => 'GX-NN-003',
                        'recipients' => [$demoUserIds['GX-NN-003'] ?? $demoUids[0]],
                        'read_ratio' => 1,
                        'at' => $now->copy()->subHours(5),
                    ],
                    [
                        'title' => '关于 2026 年度诊所营业执照电子档案复核通知',
                        'content' => '请各入驻诊所管理员在本月底前核对营业执照年检有效期。如证照已换发，请在工单中心上传扫描件，平台将在 1 个工作日内完成复审。',
                        'level' => 'info',
                        'target_type' => 'role',
                        'target_label' => '角色：门店管理员、诊所负责人',
                        'clinic_code' => null,
                        'recipients' => $demoUids,
                        'read_ratio' => 0.8,
                        'at' => $now->copy()->subDays(2),
                    ],
                    [
                        'title' => '桂诊云诊所管家 V2.6 智能随访与药房拆零功能上线完成',
                        'content' => '平台夜间平滑升级已顺利完成！现已支持患者端 AI 身边医生红牌接管与门诊拆零发药库存精确扣减，欢迎体验并反馈使用建议。',
                        'level' => 'success',
                        'target_type' => 'role',
                        'target_label' => '角色：门店医生、药房/库管',
                        'clinic_code' => null,
                        'recipients' => $demoUids,
                        'read_ratio' => 1,
                        'at' => $now->copy()->subDays(4),
                    ],
                    [
                        'title' => '紧急：邕宁济世全科诊所证照资料待补交说明',
                        'content' => '因年检扫描件缺失，系统已暂将贵诊所设为人工只读模式。请尽快通过客户工单补充清晰扫描件，核验通过后立即恢复读写服务。',
                        'level' => 'error',
                        'target_type' => 'clinic',
                        'target_label' => '诊所：邕宁济世全科诊所',
                        'clinic_code' => 'GX-NN-007',
                        'recipients' => [$demoUserIds['GX-NN-007'] ?? $demoUids[0]],
                        'read_ratio' => 1,
                        'at' => $now->copy()->subDays(4)->addHours(2),
                    ],
                    [
                        'title' => '西乡塘康宁内科诊所「经营报表」模块临时试用已开通',
                        'content' => '已为您定向开放「经营报表」模块 20 天评估特权，可实时查看门诊结构、营收趋势与药品消耗排行，试用期内升级旗舰版可叠加补贴券。',
                        'level' => 'success',
                        'target_type' => 'user',
                        'target_label' => '指定人员：黄志强',
                        'clinic_code' => 'GX-NN-004',
                        'recipients' => [$demoUserIds['GX-NN-004'] ?? $demoUids[0]],
                        'read_ratio' => 0,
                        'at' => $now->copy()->subDays(5),
                    ],
                ];

                foreach ($notifSeeds as $n) {
                    $clinicIdForNotif = $n['clinic_code']
                        ? DB::table('clinic_infos')->where('clinic_code', $n['clinic_code'])->value('id')
                        : null;
                    $recipients = array_values(array_unique(array_filter($n['recipients'])));
                    $notifId = DB::table('notifications')->insertGetId([
                        'sender_id' => $superId,
                        'clinic_id' => $clinicIdForNotif,
                        'title' => $n['title'],
                        'content' => $n['content'],
                        'level' => $n['level'],
                        'target_type' => $n['target_type'],
                        'target_label' => $n['target_label'],
                        'recipient_count' => count($recipients),
                        'created_at' => $n['at'],
                        'updated_at' => $n['at'],
                    ]);
                    $readTarget = (int) round(count($recipients) * $n['read_ratio']);
                    foreach ($recipients as $idx => $uid) {
                        DB::table('user_notifications')->insert([
                            'notification_id' => $notifId,
                            'user_id' => $uid,
                            'is_read' => $idx < $readTarget ? 1 : 0,
                            'created_at' => $n['at'],
                            'updated_at' => $n['at'],
                        ]);
                    }
                }
            }
        });
    }
}
