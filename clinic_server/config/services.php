<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'wechat_pay' => [
        'mch_id' => env('WECHAT_PAY_MCH_ID'),
        'app_id' => env('WECHAT_PAY_APP_ID'),
        'serial_no' => env('WECHAT_PAY_SERIAL_NO'),
        'private_key_path' => env('WECHAT_PAY_PRIVATE_KEY_PATH'),
        'platform_certificate_path' => env('WECHAT_PAY_PLATFORM_CERTIFICATE_PATH'),
        'api_v3_key' => env('WECHAT_PAY_API_V3_KEY'),
        'notify_url' => env('WECHAT_PAY_NOTIFY_URL'),
        'refund_notify_url' => env('WECHAT_PAY_REFUND_NOTIFY_URL'),
    ],

    'nuonuo_invoice' => [
        'app_key' => env('NUONUO_APP_KEY'),
        'app_secret' => env('NUONUO_APP_SECRET'),
        'access_token' => env('NUONUO_ACCESS_TOKEN'),
        'taxpayer_num' => env('NUONUO_TAXPAYER_NUM'),
        'base_url' => env('NUONUO_BASE_URL'),
        'method' => env('NUONUO_METHOD', 'nuonuo.ElectronInvoice.requestBillingNew'),
        'callback_url' => env('NUONUO_CALLBACK_URL'),
    ],

    // 硅基流动 DeepSeek API 配置 (已弃用)
    // 'siliconflow' => [
    //     'api_key' => env('SILICONFLOW_API_KEY'),
    //     'base_url' => env('SILICONFLOW_BASE_URL', 'https://api.siliconflow.cn/v1'),
    //     'model' => env('SILICONFLOW_MODEL', 'deepseek-ai/DeepSeek-V3'),
    //     'timeout' => env('SILICONFLOW_TIMEOUT', 30),
    //     'max_tokens' => env('SILICONFLOW_MAX_TOKENS', 2000),
    //     'temperature' => env('SILICONFLOW_TEMPERATURE', 0.3),
    // ],

    // 百川大模型 API 配置
    'baichuan' => [
        'api_key' => env('BAICHUAN_API_KEY'),
        'base_url' => env('BAICHUAN_BASE_URL', 'https://api.baichuan-ai.com/v1'),
        'model' => env('BAICHUAN_MODEL', 'Baichuan-M3-Plus'),
        'timeout' => env('BAICHUAN_TIMEOUT', 240),
        'max_tokens' => env('BAICHUAN_MAX_TOKENS', 8192),
        'temperature' => env('BAICHUAN_TEMPERATURE', 0.3),
    ],

    // 通用 OpenAI 兼容多模态视觉 AI 配置（用于采购拍单入库图片识别，支持 Qwen-VL / GLM-4V / 豆包视觉等）
    'vision_ai' => [
        'api_key' => env('VISION_AI_API_KEY'),
        'base_url' => env('VISION_AI_BASE_URL', 'https://dashscope.aliyuncs.com/compatible-mode/v1'),
        'model' => env('VISION_AI_MODEL', 'qwen-vl-max-latest'),
        'timeout' => (int) env('VISION_AI_TIMEOUT', 90),
        'max_tokens' => (int) env('VISION_AI_MAX_TOKENS', 4096),
        'temperature' => (float) env('VISION_AI_TEMPERATURE', 0.1),
    ],

];
