<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 专业调整模型
 */
class MajorAdjustment extends Model
{
    /**
     * 数据表名称
     * @var string
     */
    protected $name = 'major_adjustment';

    /**
     * 自动写入时间戳
     * @var bool
     */
    protected $autoWriteTimestamp = true;

    /**
     * 创建时间字段
     * @var string
     */
    protected $createTime = 'create_time';

    /**
     * 更新时间字段
     * @var string
     */
    protected $updateTime = 'update_time';

    /**
     * 专业调整类型：新增
     */
    const TYPE_ADD = 1;

    /**
     * 专业调整类型：停办
     */
    const TYPE_STOP = 2;

    /**
     * 专业调整类型：更新
     */
    const TYPE_UPDATE = 3;

    /**
     * 审批状态：待审批
     */
    const APPROVAL_PENDING = 0;

    /**
     * 审批状态：已通过
     */
    const APPROVAL_APPROVED = 1;

    /**
     * 审批状态：已拒绝
     */
    const APPROVAL_REJECTED = 2;

    /**
     * 获取调整类型文本
     * 
     * @param int $value 调整类型值
     * @param array $data 行数据
     * @return string
     */
    public function getAdjustmentTypeTextAttr($value, $data)
    {
        $type = isset($data['adjustment_type']) ? $data['adjustment_type'] : 0;
        $typeMap = [
            self::TYPE_ADD => '新增专业',
            self::TYPE_STOP => '停办专业',
            self::TYPE_UPDATE => '修改专业信息',
        ];
        return $typeMap[$type] ?? '未知';
    }

    /**
     * 获取审批状态文本
     * 
     * @param int $value 审批状态值
     * @param array $data 行数据
     * @return string
     */
    public function getApprovalStatusTextAttr($value, $data)
    {
        $status = isset($data['approval_status']) ? $data['approval_status'] : self::APPROVAL_PENDING;
        $statusMap = [
            self::APPROVAL_PENDING => '待审批',
            self::APPROVAL_APPROVED => '已通过',
            self::APPROVAL_REJECTED => '已拒绝',
        ];
        return $statusMap[$status] ?? '未知';
    }

    /**
     * 关联专业模型（原专业）
     * 
     * @return \think\model\relation\BelongsTo
     */
    public function originalMajor()
    {
        return $this->belongsTo(Major::class, 'major_id');
    }

    /**
     * 获取新专业信息（JSON字段）
     * 
     * @param string $value JSON字符串
     * @param array $data 行数据
     * @return array
     */
    public function getNewMajorAttr($value, $data)
    {
        return isset($data['new_major']) ? json_decode($data['new_major'], true) : [];
    }

    /**
     * 设置新专业信息
     * 
     * @param array $value 新专业数据
     * @return string
     */
    public function setNewMajorAttr($value)
    {
        return json_encode($value);
    }
}
