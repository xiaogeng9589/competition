<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie', 'login', 'logout'], // 允许跨域的路径（包含登录接口）
    'allowed_methods' => ['*'], // 允许所有请求方法（GET/POST/PUT/DELETE等）
    'allowed_origins' => ['*'], // 只允许你的前端域名访问（关键！）
    // 测试阶段可临时允许所有：'allowed_origins' => ['*'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'], // 允许所有请求头（比如 Token/Content-Type）
    'exposed_headers' => [],
    'max_age' => 0, // 预检请求缓存时间（0 表示不缓存）
    'supports_credentials' => true, // 允许携带 Cookie/Token（登录必须！）
];