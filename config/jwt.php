<?php

return [
    // JWT密钥
    'secret_key' => env('JWT_SECRET_KEY', 'school_management_system'),

    // 令牌过期时间，单位秒，默认7200秒(2小时)
    'expire_time' => env('JWT_EXPIRE_TIME', 7200),

    // 刷新令牌过期时间，单位秒，默认7天
    'refresh_expire_time' => env('JWT_REFRESH_EXPIRE_TIME', 7 * 24 * 3600),

    // 不需要验证的路由
    'exclude_routes' => [
        '/api/v1/auth/login',
        '/api/v1/auth/refresh-token',
    ],
];
