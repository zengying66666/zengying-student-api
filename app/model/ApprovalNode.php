<?php

namespace app\model;

use think\Model;

class ApprovalNode extends Model
{
    // 设置表名
    protected $name = 'approval_node';

    /**
     * 创建时间字段
     * @var string
     */
    protected $createTime = 'created_at';

    /**
     * 更新时间字段
     * @var string
     */
    protected $updateTime = 'updated_at';

    // 自动写入时间戳
    protected $autoWriteTimestamp = true;

    // 设置字段自动转换
    protected $type = [
        'approver_ids' => 'string',
        'role_ids' => 'string',
        'department_ids' => 'string',
    ];

    // 节点类型获取器
    public function getTypeTextAttr($value, $data)
    {
        $types = [
            1 => '审批节点',
            2 => '抄送节点'
        ];
        return $types[$data['type']] ?? '';
    }

    // 审批人类型获取器
    public function getApproverTypeTextAttr($value, $data)
    {
        $types = [
            1 => '指定人员',
            2 => '指定角色',
            3 => '部门主管'
        ];
        return $types[$data['approver_type']] ?? '';
    }

    // 审批类型获取器
    public function getApprovalTypeTextAttr($value, $data)
    {
        $types = [
            1 => '会签(所有人同意)',
            2 => '或签(一人同意即可)'
        ];
        return $types[$data['approval_type'] ?? 1] ?? '';
    }

    // 状态获取器
    public function getStatusTextAttr($value, $data)
    {
        return $data['status'] == 1 ? '启用' : '禁用';
    }

    // 关联流程
    public function process()
    {
        return $this->belongsTo(ApprovalProcess::class, 'process_id', 'id');
    }
}
