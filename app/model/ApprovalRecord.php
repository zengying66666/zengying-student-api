<?php

namespace app\model;

use think\Model;

class ApprovalRecord extends Model
{
    // 设置表名
    protected $name = 'approval_record';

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

    // 操作类型获取器
    public function getActionTextAttr($value, $data)
    {
        $actions = [
            0 => '待审批',
            1 => '已同意',
            2 => '已拒绝',
            3 => '自动通过'
        ];
        return $actions[$data['action']] ?? '';
    }

    // 关联审批实例
    public function instance()
    {
        return $this->belongsTo(ApprovalInstance::class, 'instance_id');
    }

    // 关联审批节点
    public function node()
    {
        return $this->belongsTo(ApprovalNode::class, 'node_id');
    }

    // 关联审批人
    public function approver()
    {
        return $this->belongsTo(\app\model\SysUser::class, 'approver_id');
    }
}
