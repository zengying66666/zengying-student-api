<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 收费计划与年级关联模型
 */
class FeePlanGrade extends Model
{
    // 设置表名
    protected $name = 'fee_plan_grade';

    // 设置主键
    protected $pk = 'id';

    // 开启自动写入时间戳字段
    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    /**
     * 关联收费计划
     */
    public function feePlan()
    {
        return $this->belongsTo(FeePlan::class, 'fee_plan_id', 'id');
    }

    /**
     * 关联年级
     */
    public function grade()
    {
        return $this->belongsTo(Grade::class, 'grade_id', 'id');
    }
}
