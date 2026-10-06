<?php

use App\Http\Controllers\Auth\WorkspaceController;
use App\Http\Controllers\Organization\CommercialController as OrganizationCommercialController;
use App\Http\Controllers\Organization\OrganizationDashboardController;
use App\Http\Controllers\Organization\OrganizationMemberController;
use App\Http\Controllers\Organization\SubscriptionController;
use App\Http\Controllers\Platform\ClinicApplicationController;
use App\Http\Controllers\Platform\OrganizationController as PlatformOrganizationController;
use App\Http\Controllers\Platform\PlatformCommercialController;
use App\Http\Controllers\Platform\WechatPayCallbackController;
use App\Http\Controllers\System\ConfigController;
use App\Http\Controllers\Clinic\ClinicSettingController;
use App\Http\Controllers\Clinic\ClinicServiceItemController;
use App\Http\Controllers\System\ImageController;
use App\Http\Controllers\System\LogController;
use App\Http\Controllers\System\MessageController;
use App\Http\Controllers\System\NotificationController;
use App\Http\Controllers\System\PermissionTemplateController;
use App\Http\Controllers\System\RolePermissionController;
use App\Http\Controllers\System\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'workspace.context'])->prefix('auth/workspaces')->group(function () {
    Route::get('/', [WorkspaceController::class, 'index']);
});

Route::middleware(['auth:sanctum', 'workspace:platform'])->prefix('platform')->group(function () {
    $management = \App\Http\Controllers\Platform\SubscriptionManagementController::class;
    Route::get('/subscriptions/summary', [$management, 'summary'])->middleware('permission:PLATFORM_DASHBOARD_VIEW');
    Route::get('/subscriptions', [$management, 'index'])->middleware('permission:PLATFORM_ORGANIZATIONS');
    Route::get('/subscriptions/{id}', [$management, 'detail'])->middleware('permission:PLATFORM_ORGANIZATIONS');
    Route::post('/subscriptions/{id}/change', [$management, 'change'])->middleware('permission:PLATFORM_SUBSCRIPTION_EDIT');
    Route::post('/subscriptions/{id}/grants', [$management, 'grant'])->middleware('permission:PLATFORM_FEATURE_GRANT');
    Route::post('/subscriptions/{id}/grants/{grantId}/revoke', [$management, 'revoke'])->middleware('permission:PLATFORM_FEATURE_GRANT');
    Route::post('/subscriptions/{id}/reminders', [$management, 'reminder'])->middleware('permission:PLATFORM_SUBSCRIPTION_EDIT');
    Route::get('/service-plans', [$management, 'plans'])->middleware('permission:PLATFORM_PLAN_MANAGE,PLATFORM_ORGANIZATIONS,PLATFORM_AUDIT_VIEW');
    Route::post('/service-plans', [$management, 'publish'])->middleware('permission:PLATFORM_PLAN_MANAGE');
    Route::post('/service-plans/{id}/versions', [$management, 'publish'])->middleware('permission:PLATFORM_PLAN_MANAGE');
    Route::get('/subscription-events', [$management, 'events'])->middleware('permission:PLATFORM_AUDIT_VIEW');
    Route::get('/dashboard', [PlatformCommercialController::class, 'dashboard'])->middleware('permission:PLATFORM_DASHBOARD_VIEW');
    Route::get('/organizations', [PlatformOrganizationController::class, 'index'])->middleware('permission:PLATFORM_ORGANIZATIONS');
    Route::get('/organizations/{id}/credentials', [\App\Http\Controllers\Platform\ClinicCredentialController::class, 'show'])->middleware('permission:PLATFORM_ORGANIZATIONS');
    Route::put('/organizations/{id}/credentials', [\App\Http\Controllers\Platform\ClinicCredentialController::class, 'update'])->middleware('permission:PLATFORM_APPLICATION_REVIEW');
    Route::post('/organizations/{id}/credentials/image', [\App\Http\Controllers\Platform\ClinicCredentialController::class, 'upload'])->middleware('permission:PLATFORM_APPLICATION_REVIEW');
    Route::post('/organizations/{id}/credentials/review', [\App\Http\Controllers\Platform\ClinicCredentialController::class, 'review'])->middleware('permission:PLATFORM_APPLICATION_REVIEW');
    Route::get('/organizations/{id}/subscription', [PlatformOrganizationController::class, 'subscription'])->middleware('permission:PLATFORM_ORGANIZATIONS');
    Route::put('/organizations/{id}/subscription', [PlatformOrganizationController::class, 'updateSubscription'])->middleware('permission:PLATFORM_SUBSCRIPTION_EDIT');
    Route::put('/organizations/{id}/status', [PlatformOrganizationController::class, 'updateStatus'])->middleware('permission:PLATFORM_ORGANIZATION_STATUS');
    Route::get('/clinic-applications', [ClinicApplicationController::class, 'index'])->middleware('permission:PLATFORM_APPLICATION_REVIEW');
    Route::post('/clinic-applications/{id}/approve', [ClinicApplicationController::class, 'approve'])->middleware('permission:PLATFORM_APPLICATION_REVIEW');
    Route::post('/clinic-applications/{id}/reject', [ClinicApplicationController::class, 'reject'])->middleware('permission:PLATFORM_APPLICATION_REVIEW');
    Route::get('/plans', [PlatformCommercialController::class, 'plans'])->middleware('permission:PLATFORM_PLAN_MANAGE');
    Route::put('/plans/{id}', [PlatformCommercialController::class, 'updatePlan'])->middleware('permission:PLATFORM_PLAN_MANAGE');
    Route::get('/upgrade-requests', [PlatformCommercialController::class, 'upgradeRequests'])->middleware('permission:PLATFORM_UPGRADE_REVIEW');
    Route::post('/upgrade-requests/{id}/review', [PlatformCommercialController::class, 'reviewUpgrade'])->middleware('permission:PLATFORM_UPGRADE_REVIEW');
    Route::get('/orders', [PlatformCommercialController::class, 'orders'])->middleware('permission:PLATFORM_ORDER_VIEW');
    Route::get('/refunds', [PlatformCommercialController::class, 'refunds'])->middleware('permission:PLATFORM_REFUND_MANAGE');
    Route::post('/orders/{id}/refund', [PlatformCommercialController::class, 'refund'])->middleware('permission:PLATFORM_REFUND_MANAGE');
    Route::get('/invoices', [PlatformCommercialController::class, 'invoices'])->middleware('permission:PLATFORM_INVOICE_MANAGE');
    Route::post('/invoices/{id}/issue', [PlatformCommercialController::class, 'issueInvoice'])->middleware('permission:PLATFORM_INVOICE_MANAGE');
    Route::get('/coupons', [PlatformCommercialController::class, 'coupons'])->middleware('permission:PLATFORM_COUPON_MANAGE');
    Route::post('/coupons', [PlatformCommercialController::class, 'storeCoupon'])->middleware('permission:PLATFORM_COUPON_MANAGE');
    Route::get('/organizations/{id}/notes', [PlatformCommercialController::class, 'customerNotes'])->middleware('permission:PLATFORM_CUSTOMER_MANAGE');
    Route::post('/organizations/{id}/notes', [PlatformCommercialController::class, 'storeCustomerNote'])->middleware('permission:PLATFORM_CUSTOMER_MANAGE');
    Route::get('/tickets', [PlatformCommercialController::class, 'tickets'])->middleware('permission:PLATFORM_TICKET_MANAGE');
    Route::get('/tickets/{id}', [PlatformCommercialController::class, 'ticket'])->middleware('permission:PLATFORM_TICKET_MANAGE');
    Route::post('/tickets/{id}/reply', [PlatformCommercialController::class, 'replyTicket'])->middleware('permission:PLATFORM_TICKET_MANAGE');
    Route::get('/announcements', [PlatformCommercialController::class, 'announcements'])->middleware('permission:PLATFORM_ANNOUNCEMENT_MANAGE');
    Route::post('/announcements', [PlatformCommercialController::class, 'storeAnnouncement'])->middleware('permission:PLATFORM_ANNOUNCEMENT_MANAGE');
    Route::get('/audit', [PlatformCommercialController::class, 'audit'])->middleware('permission:PLATFORM_AUDIT_VIEW');
    Route::get('/health', [PlatformCommercialController::class, 'health'])->middleware('permission:PLATFORM_SYSTEM_HEALTH');
});

Route::post('/platform/callbacks/wechat/payment', [WechatPayCallbackController::class, 'payment']);

Route::middleware(['auth:sanctum', 'workspace:organization'])->prefix('organization')->group(function () {
    Route::get('/dashboard/summary', OrganizationDashboardController::class)->middleware('permission:ORG_DASHBOARD_VIEW,ORG_DASHBOARD');
    Route::get('/members', [OrganizationMemberController::class, 'index'])->middleware('permission:ORG_MEMBER_MANAGE');
    Route::post('/members', [OrganizationMemberController::class, 'store'])->middleware('permission:ORG_MEMBER_MANAGE');
    Route::put('/members/{id}/status', [OrganizationMemberController::class, 'updateStatus'])->middleware('permission:ORG_MEMBER_MANAGE');
    Route::put('/owner', [OrganizationMemberController::class, 'transferOwner'])->middleware('permission:ORG_MEMBER_MANAGE');
    Route::get('/subscription', [SubscriptionController::class, 'show'])->middleware('permission:ORG_DASHBOARD');
    Route::put('/primary-clinic', [SubscriptionController::class, 'updatePrimaryClinic'])->middleware('permission:ORG_CLINIC_MANAGE,CLINIC_EDIT');
    Route::prefix('commercial')->middleware('permission:ORG_COMMERCIAL')->group(function () {
        Route::get('/overview', [OrganizationCommercialController::class, 'overview']);
        Route::post('/upgrade-requests', [OrganizationCommercialController::class, 'requestUpgrade']);
        Route::post('/renew', [OrganizationCommercialController::class, 'renew']);
        Route::get('/orders', [OrganizationCommercialController::class, 'orders']);
        Route::post('/orders/{id}/native-pay', [OrganizationCommercialController::class, 'nativePay']);
        Route::get('/tickets', [OrganizationCommercialController::class, 'tickets']);
        Route::post('/tickets', [OrganizationCommercialController::class, 'createTicket']);
        Route::get('/announcements', [OrganizationCommercialController::class, 'announcements']);
        Route::get('/invoice-profile', [OrganizationCommercialController::class, 'invoiceProfile']);
        Route::put('/invoice-profile', [OrganizationCommercialController::class, 'saveInvoiceProfile']);
        Route::get('/invoices', [OrganizationCommercialController::class, 'invoices']);
        Route::post('/orders/{id}/invoice', [OrganizationCommercialController::class, 'requestInvoice']);
    });
});

// ==================== 用户认证和管理接口 ====================
Route::prefix('user')->group(function () {
    // ========== 公开接口（无需认证） ==========
    Route::post('/login', [UserController::class, 'login']); // 用户登录

    // ========== 需要认证的接口 ==========
    Route::middleware(['auth:sanctum', 'workspace.context'])->group(function () {
        Route::post('/logout', [UserController::class, 'logout']); // 用户退出登录
        Route::get('/info', [UserController::class, 'info']); // 获取当前用户信息
        Route::put('/change-password', [UserController::class, 'changePassword']); // 修改密码
        Route::put('/profile', [UserController::class, 'updateProfile']); // 更新用户信息
    });
});

// ==================== 用户管理接口 ====================
Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('users')->middleware('workspace:organization')->group(function () {
        Route::get('/', [UserController::class, 'getUserList'])->middleware('permission:USER_LIST');
        Route::post('/', [UserController::class, 'createUser'])->middleware('permission:USER_CREATE');
        Route::put('/{id}', [UserController::class, 'updateUser'])->middleware('permission:USER_EDIT');
        Route::delete('/{id}', [UserController::class, 'deleteUser'])->middleware('permission:USER_DELETE');
        Route::put('/{id}/toggle-status', [UserController::class, 'toggleUserStatus'])->middleware('permission:USER_TOGGLE_STATUS');
        Route::put('/{id}/reset-password', [UserController::class, 'resetPassword'])->middleware('permission:USER_RESET_PASSWORD');
    });
});

// ==================== 角色权限管理接口（诊所管理员和超级管理员可访问） ====================
Route::middleware(['auth:sanctum', 'workspace:organization'])->group(function () {
    Route::get('/permissions/tree', [RolePermissionController::class, 'getPermissionTree'])->middleware('permission:ROLE_ASSIGN_PERMISSION,ROLE_LIST');
    Route::get('/permissions', [RolePermissionController::class, 'permissionList'])->middleware('permission:ROLE_ASSIGN_PERMISSION,ROLE_LIST');

    Route::get('/roles', [RolePermissionController::class, 'roleList'])->middleware('permission:ROLE_LIST');
    Route::post('/roles', [RolePermissionController::class, 'createRole'])->middleware('permission:ROLE_CREATE');
    Route::put('/roles/{id}', [RolePermissionController::class, 'updateRole'])->middleware('permission:ROLE_EDIT');
    Route::delete('/roles/{id}', [RolePermissionController::class, 'deleteRole'])->middleware('permission:ROLE_DELETE');

    Route::post('/roles/{roleId}/bind-permissions', [RolePermissionController::class, 'bindPermissionsToRole'])->middleware('permission:ROLE_ASSIGN_PERMISSION');
    Route::delete('/roles/{roleId}/unbind-permissions', [RolePermissionController::class, 'unbindPermissionsFromRole'])->middleware('permission:ROLE_ASSIGN_PERMISSION');
    Route::get('/roles/{roleId}/permissions', [RolePermissionController::class, 'getRolePermissions'])->middleware('permission:ROLE_VIEW,ROLE_ASSIGN_PERMISSION,ROLE_LIST');

    Route::get('/auth-marks', [\App\Http\Controllers\System\RolePermissionController::class, 'getAllAuthMarks'])->middleware('permission:ROLE_ASSIGN_PERMISSION,ROLE_LIST');

    Route::get('/permission-templates', [PermissionTemplateController::class, 'index'])->middleware('permission:ROLE_ASSIGN_PERMISSION,ROLE_LIST');
    Route::get('/permission-templates/{id}', [PermissionTemplateController::class, 'show'])->middleware('permission:ROLE_ASSIGN_PERMISSION,ROLE_LIST');
    Route::post('/permission-templates', [PermissionTemplateController::class, 'store'])->middleware('permission:ROLE_ASSIGN_PERMISSION');
    Route::put('/permission-templates/{id}', [PermissionTemplateController::class, 'update'])->middleware('permission:ROLE_ASSIGN_PERMISSION');
    Route::delete('/permission-templates/{id}', [PermissionTemplateController::class, 'destroy'])->middleware('permission:ROLE_ASSIGN_PERMISSION');
    Route::get('/permission-templates/{id}/permissions', [PermissionTemplateController::class, 'getTemplatePermissions'])->middleware('permission:ROLE_ASSIGN_PERMISSION,ROLE_LIST');
});

// ==================== 角色权限管理接口（仅超级管理员可访问 - 危险操作） ====================
Route::middleware(['auth:sanctum', 'workspace:organization', 'permission:SUPER'])->group(function () {
    Route::post('/permissions', [RolePermissionController::class, 'createPermission']);
    Route::put('/permissions/{id}', [RolePermissionController::class, 'updatePermission']);
    Route::delete('/permissions/{id}', [RolePermissionController::class, 'deletePermission']);

    Route::post('/users/{userId}/bind-role', [RolePermissionController::class, 'bindRoleToUser']);
    Route::delete('/users/{userId}/unbind-role', [RolePermissionController::class, 'unbindRoleFromUser']);
    Route::get('/users/{userId}/role', [RolePermissionController::class, 'getUserRole']);
});

// ==================== 系统参数配置接口 ====================
Route::middleware(['auth:sanctum', 'workspace:organization,clinic'])->prefix('clinic-settings')->group(function () {
    Route::get('/', [ClinicSettingController::class, 'show']);
    Route::post('/photo', [ClinicSettingController::class, 'uploadPhoto']);
    Route::get('/consultation/doctors', [ClinicSettingController::class, 'consultationFees']);
    Route::put('/consultation/doctors/{doctorId}', [ClinicSettingController::class, 'updateConsultationFee']);
    Route::put('/{section}', [ClinicSettingController::class, 'update']);
});

Route::middleware(['auth:sanctum', 'workspace:organization,clinic'])->prefix('clinic-service-items')->group(function () {
    Route::get('/', [ClinicServiceItemController::class, 'index']);
    Route::post('/', [ClinicServiceItemController::class, 'store']);
    Route::put('/{id}', [ClinicServiceItemController::class, 'update']);
    Route::delete('/{id}', [ClinicServiceItemController::class, 'destroy']);
});

Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('configs')->middleware('workspace:organization')->group(function () {
        Route::get('/', [ConfigController::class, 'getConfigList'])->middleware('permission:CONFIG_LIST');
        Route::post('/', [ConfigController::class, 'setConfig'])->middleware('permission:CONFIG_CREATE');
        Route::delete('/{id}', [ConfigController::class, 'deleteConfig'])->middleware('permission:CONFIG_DELETE');
    });
});

// ==================== 日志管理接口 ====================
Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('logs')->middleware('workspace:organization')->group(function () {
        Route::get('/operation', [LogController::class, 'getOperationLogs'])->middleware('permission:LOG_OPERATION');
        Route::get('/login', [LogController::class, 'getLoginLogs'])->middleware('permission:LOG_VIEW');
        Route::get('/sensitive', [LogController::class, 'getSensitiveLogs'])->middleware('permission:LOG_VIEW');
        Route::get('/export', [LogController::class, 'exportOperationLogs'])->middleware('permission:LOG_EXPORT');
    });
});

// ==================== 图片管理接口 ====================
Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('images')->middleware('workspace:clinic')->group(function () {
        Route::post('/upload', [ImageController::class, 'upload']);
        Route::get('/', [ImageController::class, 'index']);
        Route::put('/{id}/set-default', [ImageController::class, 'setDefault']);
        Route::delete('/{id}', [ImageController::class, 'destroy']);
    });
});

// ==================== 消息管理接口 ====================
Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('messages')->middleware('workspace:clinic')->group(function () {
        Route::post('/system', [MessageController::class, 'sendSystemMessage']);
        Route::get('/', [MessageController::class, 'getMessages']);
        Route::get('/unread-count', [MessageController::class, 'getUnreadCount']);
        Route::put('/{id}/read', [MessageController::class, 'markAsRead']);
        Route::put('/read-all', [MessageController::class, 'markAllAsRead']);
    });
});

// ==================== 通知管理接口 ====================
Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('notifications')->middleware('workspace:clinic')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::get('/unread-count', [NotificationController::class, 'unreadCount']);
        Route::put('/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::put('/read-all', [NotificationController::class, 'markAllAsRead']);
        Route::delete('/{id}', [NotificationController::class, 'destroy']);
    });
});

// 通知发布与发送记录仅允许平台超级管理员使用。
Route::middleware(['auth:sanctum', 'workspace:platform', 'permission:PLATFORM_NOTIFICATION_MANAGE'])
    ->prefix('platform/notifications')->group(function () {
        Route::post('/send', [NotificationController::class, 'send']);
        Route::get('/targets', [NotificationController::class, 'targets']);
        Route::get('/history', [NotificationController::class, 'history']);
    });
