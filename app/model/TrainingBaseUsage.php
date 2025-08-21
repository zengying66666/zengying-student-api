<?php

declare(strict_types=1);

namespace app\model;

use think\Model;
use think\model\concern\SoftDelete;

/**
 * 实训基地使用登记模型
 */
class TrainingBaseUsage extends Model
{
    use SoftDelete;

    // 设置软删除标识字段
    protected $deleteTime = 'delete_time';
    protected $defaultSoftDelete = 0;

    // 设置表名
    protected $name = 'training_base_usage';

    // 自动写入时间戳
    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    // 状态常量
    const STATUS_PENDING = 0;   // 待审核
    const STATUS_APPROVED = 1;  // 已批准
    const STATUS_REJECTED = 2;  // 已拒绝

    /**
     * 获取状态文本
     */
    public function getStatusTextAttr($value, $data)
    {
        $status = isset($data['status']) ? $data['status'] : self::STATUS_PENDING;
        $statusMap = [
            self::STATUS_PENDING => '待审核',
            self::STATUS_APPROVED => '已批准',
            self::STATUS_REJECTED => '已拒绝'
        ];
        return $statusMap[$status] ?? '未知';
    }

    /**
     * 关联实训基地
     */
    public function trainingBase()
    {
        return $this->belongsTo(TrainingBase::class, 'training_base_id');
    }

    /**
     * 关联教师
     */
    public function teacher()
    {
        return $this->belongsTo(StaffArchive::class, 'teacher_id');
    }

    /**
     * 关联使用班级
     */
    public function usageClasses()
    {
        return $this->hasMany(TrainingBaseUsageClass::class, 'usage_id');
    }

    /**
     * 关联日课程
     */
    public function dailyCourse()
    {
        return $this->belongsTo(DailyCourse::class, 'time_id');
    }
}
