<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $brand = '桂诊云诊所管家';
            DB::table('configs')->where('key', 'system_name')
                ->whereIn('value', ['桂医云诊所管理系统', '桂诊云医疗系统', '桂诊云'])
                ->update(['value' => $brand]);

            foreach (['platform_plans', 'platform_plan_versions'] as $table) {
                foreach (['轻享单店版', '标准成长版', '旗舰智能版', '经典年付版'] as $edition) {
                    DB::table($table)->where('name', "桂诊云 · {$edition}")
                        ->update(['name' => "{$brand} · {$edition}"]);
                }
            }
            foreach ([
                ['patient_portal_items', 'title', '欢迎使用桂诊云'],
                ['suppliers', 'supplier_name', '桂诊云演示医药供应商'],
                ['inventory_items', 'manufacturer', '桂诊云演示器械厂'],
                ['platform_announcements', 'title', '桂诊云 V2.6 升级公告：AI 身边医生咨询接管与药房拆零发药全面上线'],
                ['platform_announcements', 'content', '各位诊所负责人您好：桂诊云平台已完成 V2.6 版本平滑升级，新增患者端 AI 问诊红牌预警接管、拆零药品精准库存扣减与电子处方合规校验能力，升级过程零停机。'],
                ['notifications', 'title', '桂诊云 V2.6 智能随访与药房拆零功能上线完成'],
                ['notifications', 'content', '您好，贵诊所当前「桂诊云 · 标准成长版」将于 5 天后到期。为避免系统切换至历史只读影响接诊与发药，请提前完成续期并核对开票抬头。'],
            ] as [$table, $field, $original]) {
                DB::table($table)->where($field, $original)
                    ->update([$field => str_replace('桂诊云', $brand, $original)]);
            }
        });
    }

    public function down(): void
    {
        // User-edited display names must survive schema rollbacks.
    }
};
