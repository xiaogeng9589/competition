<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->string('service_status', 20)->default('active')->after('status')->comment('服务状态：active/read_only');
            $table->string('service_lock_reason', 500)->nullable()->after('service_status')->comment('只读原因');
            $table->dateTime('service_locked_at')->nullable()->after('service_lock_reason')->comment('进入只读时间');
            $table->foreignId('service_locked_by')->nullable()->after('service_locked_at')->constrained('users')->nullOnDelete()->comment('执行只读的平台用户 ID');
        });

        Schema::table('organization_subscriptions', function (Blueprint $table) {
            $table->string('source', 20)->default('legacy_manual')->after('status')->comment('授权来源：trial/paid/manual/legacy_manual');
        });

        Schema::create('platform_plans', function (Blueprint $table) {
            $table->id()->comment('平台套餐 ID');
            $table->foreignId('edition_id')->constrained('clinic_editions')->restrictOnDelete()->comment('诊所版本 ID');
            $table->string('code', 50)->unique()->comment('套餐编码');
            $table->string('name', 100)->comment('套餐名称');
            $table->unsignedBigInteger('annual_price_cents')->default(0)->comment('年费，单位分');
            $table->string('currency', 8)->default('CNY')->comment('币种');
            $table->tinyInteger('status')->default(0)->comment('状态：1 启用，0 停用');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('platform_coupons', function (Blueprint $table) {
            $table->id()->comment('优惠券 ID');
            $table->string('code', 50)->unique()->comment('优惠码');
            $table->string('name', 100)->comment('优惠券名称');
            $table->string('discount_type', 20)->comment('优惠类型：fixed/percent');
            $table->unsignedBigInteger('discount_value')->comment('固定优惠分或折扣万分比');
            $table->unsignedInteger('usage_limit')->nullable()->comment('总使用次数限制');
            $table->unsignedInteger('used_count')->default(0)->comment('已使用次数');
            $table->dateTime('starts_at')->nullable()->comment('生效时间');
            $table->dateTime('expires_at')->nullable()->comment('失效时间');
            $table->tinyInteger('status')->default(1)->comment('状态：1 启用，0 停用');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('platform_upgrade_requests', function (Blueprint $table) {
            $table->id()->comment('升级申请 ID');
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete()->comment('组织 ID');
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete()->comment('申请人 ID');
            $table->foreignId('from_edition_id')->constrained('clinic_editions')->restrictOnDelete()->comment('原版本 ID');
            $table->foreignId('to_edition_id')->constrained('clinic_editions')->restrictOnDelete()->comment('目标版本 ID');
            $table->string('status', 20)->default('pending')->comment('状态：pending/approved/rejected/completed');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete()->comment('审核平台用户 ID');
            $table->dateTime('reviewed_at')->nullable()->comment('审核时间');
            $table->string('review_remark', 500)->nullable()->comment('审核备注');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['organization_id', 'status'], 'idx_upgrade_requests_org_status');
        });

        Schema::create('platform_orders', function (Blueprint $table) {
            $table->id()->comment('平台订单 ID');
            $table->string('order_no', 40)->unique()->comment('平台订单号');
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete()->comment('组织 ID');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete()->comment('下单人 ID');
            $table->foreignId('plan_id')->constrained('platform_plans')->restrictOnDelete()->comment('套餐 ID');
            $table->foreignId('edition_id')->constrained('clinic_editions')->restrictOnDelete()->comment('购买版本 ID');
            $table->foreignId('upgrade_request_id')->nullable()->constrained('platform_upgrade_requests')->nullOnDelete()->comment('升级申请 ID');
            $table->foreignId('coupon_id')->nullable()->constrained('platform_coupons')->nullOnDelete()->comment('优惠券 ID');
            $table->string('order_type', 20)->comment('订单类型：renewal/upgrade');
            $table->string('status', 20)->default('pending')->comment('状态：pending/paid/closed/refunding/refunded');
            $table->unsignedBigInteger('original_amount_cents')->comment('原价，单位分');
            $table->unsignedBigInteger('discount_amount_cents')->default(0)->comment('优惠金额，单位分');
            $table->unsignedBigInteger('payable_amount_cents')->comment('应付金额，单位分');
            $table->string('currency', 8)->default('CNY')->comment('币种');
            $table->dateTime('service_starts_at')->comment('授权开始时间');
            $table->dateTime('service_expires_at')->comment('授权到期时间');
            $table->unsignedInteger('max_clinics')->default(1)->comment('订单授权门店额度');
            $table->json('price_snapshot')->comment('套餐及计价快照');
            $table->dateTime('payment_expires_at')->comment('支付截止时间');
            $table->dateTime('paid_at')->nullable()->comment('支付完成时间');
            $table->dateTime('closed_at')->nullable()->comment('关闭时间');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['organization_id', 'status', 'created_at'], 'idx_platform_orders_org_status');
        });

        Schema::create('platform_payments', function (Blueprint $table) {
            $table->id()->comment('支付记录 ID');
            $table->foreignId('order_id')->unique()->constrained('platform_orders')->cascadeOnDelete()->comment('订单 ID');
            $table->string('channel', 20)->default('wechat_native')->comment('支付渠道');
            $table->string('out_trade_no', 40)->unique()->comment('微信商户订单号');
            $table->string('provider_transaction_id', 64)->nullable()->unique()->comment('微信支付交易号');
            $table->string('status', 20)->default('pending')->comment('状态：pending/paid/closed/refunded');
            $table->unsignedBigInteger('amount_cents')->comment('支付金额，单位分');
            $table->text('code_url')->nullable()->comment('Native 支付二维码地址');
            $table->dateTime('notified_at')->nullable()->comment('支付通知时间');
            $table->json('provider_meta')->nullable()->comment('脱敏后的渠道响应元数据');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('platform_refunds', function (Blueprint $table) {
            $table->id()->comment('退款记录 ID');
            $table->string('refund_no', 40)->unique()->comment('平台退款号');
            $table->foreignId('order_id')->constrained('platform_orders')->restrictOnDelete()->comment('订单 ID');
            $table->foreignId('payment_id')->constrained('platform_payments')->restrictOnDelete()->comment('支付记录 ID');
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete()->comment('发起退款的平台用户 ID');
            $table->string('provider_refund_id', 64)->nullable()->unique()->comment('微信退款单号');
            $table->string('status', 20)->default('processing')->comment('状态：processing/success/failed');
            $table->unsignedBigInteger('amount_cents')->comment('退款金额，单位分');
            $table->string('reason', 500)->comment('退款原因');
            $table->dateTime('notified_at')->nullable()->comment('退款通知时间');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('platform_invoice_profiles', function (Blueprint $table) {
            $table->id()->comment('开票资料 ID');
            $table->foreignId('organization_id')->unique()->constrained('organizations')->cascadeOnDelete()->comment('组织 ID');
            $table->string('title', 200)->comment('发票抬头');
            $table->string('tax_no', 50)->comment('纳税人识别号');
            $table->string('address', 300)->nullable()->comment('注册地址');
            $table->string('phone', 30)->nullable()->comment('注册电话');
            $table->string('bank_name', 100)->nullable()->comment('开户银行');
            $table->string('bank_account', 100)->nullable()->comment('银行账号');
            $table->string('email', 150)->comment('接收发票邮箱');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('platform_invoices', function (Blueprint $table) {
            $table->id()->comment('平台发票 ID');
            $table->foreignId('order_id')->unique()->constrained('platform_orders')->restrictOnDelete()->comment('订单 ID');
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete()->comment('组织 ID');
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete()->comment('申请人 ID');
            $table->string('provider', 20)->default('nuonuo')->comment('开票服务商');
            $table->string('provider_invoice_id', 100)->nullable()->unique()->comment('服务商发票标识');
            $table->string('status', 20)->default('pending')->comment('状态：pending/issuing/issued/failed/red');
            $table->unsignedBigInteger('amount_cents')->comment('开票金额，单位分');
            $table->json('profile_snapshot')->comment('开票资料快照');
            $table->string('file_path', 500)->nullable()->comment('私有存储中的发票文件路径');
            $table->string('error_message', 500)->nullable()->comment('脱敏失败原因');
            $table->dateTime('issued_at')->nullable()->comment('开票时间');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('platform_coupon_redemptions', function (Blueprint $table) {
            $table->id()->comment('优惠券核销记录 ID');
            $table->foreignId('coupon_id')->constrained('platform_coupons')->restrictOnDelete()->comment('优惠券 ID');
            $table->foreignId('order_id')->unique()->constrained('platform_orders')->cascadeOnDelete()->comment('订单 ID');
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete()->comment('组织 ID');
            $table->unsignedBigInteger('discount_amount_cents')->comment('优惠金额，单位分');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['coupon_id', 'organization_id'], 'uk_coupon_org');
        });

        Schema::create('platform_support_tickets', function (Blueprint $table) {
            $table->id()->comment('客户工单 ID');
            $table->string('ticket_no', 40)->unique()->comment('工单编号');
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete()->comment('组织 ID');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete()->comment('创建人 ID');
            $table->string('subject', 200)->comment('工单主题');
            $table->string('category', 30)->default('technical')->comment('类别');
            $table->string('priority', 20)->default('normal')->comment('优先级');
            $table->string('status', 20)->default('open')->comment('状态：open/processing/resolved/closed');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete()->comment('平台处理人 ID');
            $table->dateTime('resolved_at')->nullable()->comment('解决时间');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['organization_id', 'status'], 'idx_support_tickets_org_status');
        });

        Schema::create('platform_support_messages', function (Blueprint $table) {
            $table->id()->comment('工单消息 ID');
            $table->foreignId('ticket_id')->constrained('platform_support_tickets')->cascadeOnDelete()->comment('工单 ID');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete()->comment('发送人 ID');
            $table->text('content')->comment('消息内容');
            $table->json('diagnostic_snapshot')->nullable()->comment('白名单脱敏诊断信息');
            $table->timestamps();
        });

        Schema::create('platform_support_attachments', function (Blueprint $table) {
            $table->id()->comment('工单附件 ID');
            $table->foreignId('message_id')->constrained('platform_support_messages')->cascadeOnDelete()->comment('工单消息 ID');
            $table->string('original_name', 255)->comment('原文件名');
            $table->string('file_path', 500)->comment('私有存储路径');
            $table->string('mime_type', 100)->comment('文件类型');
            $table->unsignedBigInteger('file_size')->comment('文件大小');
            $table->timestamps();
        });

        Schema::create('platform_announcements', function (Blueprint $table) {
            $table->id()->comment('平台公告 ID');
            $table->string('title', 200)->comment('公告标题');
            $table->text('content')->comment('公告内容');
            $table->string('audience_type', 20)->default('all')->comment('范围：all/edition/organization');
            $table->unsignedBigInteger('audience_id')->nullable()->comment('版本或组织 ID');
            $table->string('status', 20)->default('draft')->comment('状态：draft/published/withdrawn');
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete()->comment('发布人 ID');
            $table->dateTime('published_at')->nullable()->comment('发布时间');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('platform_announcement_receipts', function (Blueprint $table) {
            $table->id()->comment('公告阅读记录 ID');
            $table->foreignId('announcement_id')->constrained('platform_announcements')->cascadeOnDelete()->comment('公告 ID');
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete()->comment('组织 ID');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete()->comment('阅读人 ID');
            $table->dateTime('read_at')->comment('阅读时间');
            $table->unique(['announcement_id', 'user_id'], 'uk_announcement_user');
        });

        Schema::create('platform_customer_notes', function (Blueprint $table) {
            $table->id()->comment('客户跟进记录 ID');
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete()->comment('组织 ID');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete()->comment('平台用户 ID');
            $table->string('stage', 30)->default('active')->comment('客户阶段');
            $table->text('content')->comment('跟进内容');
            $table->dateTime('next_contact_at')->nullable()->comment('下次联系时间');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('platform_subscription_events', function (Blueprint $table) {
            $table->id()->comment('授权变更事件 ID');
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete()->comment('组织 ID');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete()->comment('操作人 ID');
            $table->string('event_type', 30)->comment('事件类型');
            $table->string('source_type', 30)->comment('来源类型');
            $table->unsignedBigInteger('source_id')->nullable()->comment('来源记录 ID');
            $table->json('before_snapshot')->nullable()->comment('变更前快照');
            $table->json('after_snapshot')->comment('变更后快照');
            $table->string('reason', 500)->nullable()->comment('变更原因');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['organization_id', 'created_at'], 'idx_subscription_events_org_time');
        });

        $now = now();
        foreach (DB::table('clinic_editions')->whereIn('code', ['SOLO', 'MULTI_CLINIC'])->get() as $edition) {
            DB::table('platform_plans')->insert([
                'edition_id' => $edition->id,
                'code' => $edition->code.'_ANNUAL',
                'name' => $edition->name.'年付套餐',
                'annual_price_cents' => 0,
                'currency' => 'CNY',
                'status' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_subscription_events');
        Schema::dropIfExists('platform_customer_notes');
        Schema::dropIfExists('platform_announcement_receipts');
        Schema::dropIfExists('platform_announcements');
        Schema::dropIfExists('platform_support_attachments');
        Schema::dropIfExists('platform_support_messages');
        Schema::dropIfExists('platform_support_tickets');
        Schema::dropIfExists('platform_coupon_redemptions');
        Schema::dropIfExists('platform_invoices');
        Schema::dropIfExists('platform_invoice_profiles');
        Schema::dropIfExists('platform_refunds');
        Schema::dropIfExists('platform_payments');
        Schema::dropIfExists('platform_orders');
        Schema::dropIfExists('platform_upgrade_requests');
        Schema::dropIfExists('platform_coupons');
        Schema::dropIfExists('platform_plans');

        Schema::table('organization_subscriptions', fn (Blueprint $table) => $table->dropColumn('source'));
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropForeign(['service_locked_by']);
            $table->dropColumn(['service_status', 'service_lock_reason', 'service_locked_at', 'service_locked_by']);
        });
    }
};
