<?php
// +----------------------------------------------------------------------
// | 控制台配置
// +----------------------------------------------------------------------
return [
    // 指令定义
    'commands' => [
        'clean:orphan-files' => 'app\command\CleanOrphanFiles',
        'cron:task' => 'app\command\Task',
        'oss:list' => 'app\command\ListOssFiles',
        'oss:delete' => 'app\command\DeleteOssFile',
    ],
];
