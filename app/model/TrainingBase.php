<?php

declare(strict_types=1);

namespace app\model;

use think\Model;
use think\model\concern\SoftDelete;

/**
 * 实训基地模型
 */
class TrainingBase extends Model
{
    use SoftDelete;

    // 设置软删除标识字段
    protected $deleteTime = 'delete_time';
    protected $defaultSoftDelete = 0;

    // 设置表名
    protected $name = 'training_base';

    // 自动写入时间戳
    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    // 实训基地类型常量
    const TYPE_LAB = 1;       // 实验室
    const TYPE_CENTER = 2;    // 实训中心
    const TYPE_BASE = 3;      // 校企合作基地

    /**
     * 获取类型文本
     */
    public function getTypeTextAttr($value, $data)
    {
        $type = isset($data['type']) ? $data['type'] : self::TYPE_LAB;
        $typeMap = [
            self::TYPE_LAB => '实验室',
            self::TYPE_CENTER => '实训中心',
            self::TYPE_BASE => '校企合作基地'
        ];
        return $typeMap[$type] ?? '未知';
    }

    /**
     * 关联实训基地设备设施
     */
    public function equipments()
    {
        return $this->hasMany(TrainingBaseEquipment::class, 'training_base_id');
    }

    /**
     * 关联部门
     */
    public function department()
    {
        return $this->belongsTo('app\model\Department', 'department_id');
    }
}
