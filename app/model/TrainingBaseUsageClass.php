<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 实训基地使用班级关联模型
 */
class TrainingBaseUsageClass extends Model
{
    // 设置表名
    protected $name = 'training_base_usage_class';

    // 自动写入时间戳
    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = false;

    /**
     * 关联使用登记
     */
    public function usage()
    {
        return $this->belongsTo(TrainingBaseUsage::class, 'usage_id');
    }

    /**
     * 关联班级
     */
    public function class()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }
}
