<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 监控设备模型
 */
class SurveillanceDevice extends Model
{
    // 设置表名
    protected $name = 'surveillance_device';

    // 自动写入时间戳
    protected $autoWriteTimestamp = true;

    // 设备状态：启用
    const STATUS_ENABLED = 1;

    // 是否默认设备：是
    const IS_DEFAULT_YES = 1;
}
