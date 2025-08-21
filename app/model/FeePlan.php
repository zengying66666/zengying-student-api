<?php

declare(strict_types=1);

namespace app\model;

use think\Model;
use think\model\concern\SoftDelete;

/**
 * 收费计划模型
 */
class FeePlan extends Model
{
    use SoftDelete;

    // 设置软删除标识字段
    protected $deleteTime = 'delete_time';
    protected $defaultSoftDelete = 0;

    // 设置表名
    protected $name = 'fee_plan';

    // 自动写入时间戳
    protected $autoWriteTimestamp = true;

    /**
     * 关联费用类型
     */
    public function feeType()
    {
        return $this->belongsTo(FeeType::class, 'fee_type_id');
    }
}
