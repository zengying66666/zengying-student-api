<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 请假类型模型
 * 
 * @property int $id 请假类型ID
 * @property string $name 请假类型名称
 * @property string $code 请假类型编码
 * @property int $max_days 最大请假天数
 * @property int $require_proof 是否需要证明材料
 * @property int $status 状态：0-禁用，1-启用
 * @property string $remark 备注
 * @property string $create_time 创建时间
 * @property string $update_time 更新时间
 */
class LeaveType extends Model
{
    // 设置表名
    protected $name = 'leave_type';

    // 设置主键
    protected $pk = 'id';

    // 自动时间戳
    protected $autoWriteTimestamp = true;

    // 设置创建时间字段
    protected $createTime = 'create_time';

    // 设置更新时间字段
    protected $updateTime = 'update_time';

    // 类型转换
    protected $type = [
        'id' => 'integer',
        'max_days' => 'integer',
        'require_proof' => 'boolean',
        'status' => 'integer',
    ];

    // 属性修改器
    public function getRequireProofAttr($value)
    {
        return (bool)$value;
    }

    // 状态获取器
    public function getStatusTextAttr($value, $data)
    {
        return $data['status'] == 1 ? '启用' : '禁用';
    }

    // 是否需要证明材料获取器
    public function getRequireProofTextAttr($value, $data)
    {
        return $data['require_proof'] == 1 ? '是' : '否';
    }
}
