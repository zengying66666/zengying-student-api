<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 实训基地设备设施模型
 */
class TrainingBaseEquipment extends Model
{
    // 设置表名
    protected $name = 'training_base_equipment';

    // 自动写入时间戳
    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    /**
     * 关联实训基地
     */
    public function trainingBase()
    {
        return $this->belongsTo(TrainingBase::class, 'training_base_id');
    }
}
