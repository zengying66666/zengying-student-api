<?php
// +----------------------------------------------------------------------
// | 阿里云OSS配置
// +----------------------------------------------------------------------

return [
    // AccessKey ID
    'access_key_id' => env('OSS.OSS_ACCESS_KEY_ID', ''),

    // AccessKey Secret
    'access_key_secret' => env('OSS.OSS_ACCESS_KEY_SECRET', ''),

    // 地域节点
    'endpoint' => env('OSS.OSS_ENDPOINT', 'oss-cn-hangzhou.aliyuncs.com'),

    // Bucket名称
    'bucket' => env('OSS.OSS_BUCKET', ''),

    // CDN域名，如果配置了CDN加速，可以填写
    'cdn_domain' => env('OSS.OSS_CDN_DOMAIN', ''),

    // 超时时间
    'timeout' => 3600,
];
