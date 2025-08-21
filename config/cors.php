<?php
// 跨域配置
return [
    // 允许跨域访问的域名
    'allow_origin'      => ['*'],
    // 允许跨域访问的头信息
    'allow_headers'     => 'Authorization, Content-Type, If-Match, If-Modified-Since, If-None-Match, If-Unmodified-Since, X-Requested-With, X-Token, X-CSRF-TOKEN, X-Signature, X-Timestamp, X-XSRF-TOKEN, Accept, Origin',
    // 允许跨域请求的方法
    'allow_methods'     => 'GET, POST, PUT, PATCH, DELETE, OPTIONS, HEAD',
    // 是否允许发送Cookie
    'allow_credentials' => true,
    // 预检请求的缓存时间（秒）
    'max_age'           => 86400, // 24小时
    // 暴露给外部的头信息
    'expose_headers'    => 'Content-Disposition, Content-Length, X-Total-Count, X-Pagination',
    // 是否自动处理OPTIONS请求
    'auto_options'      => true,
];
