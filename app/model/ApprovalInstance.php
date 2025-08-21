<?php

namespace app\model;

use think\Model;

class ApprovalInstance extends Model
{
    // 设置表名
    protected $name = 'approval_instance';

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

    // 设置JSON类型字段
    protected $json = ['form_data'];
    protected $jsonAssoc = true;

    // 状态获取器
    public function getStatusTextAttr($value, $data)
    {
        $status = [
            0 => '审批中',
            1 => '已通过',
            2 => '已驳回',
            3 => '已撤回',
            4 => '已销假'
        ];
        return isset($status[$data['status']]) ? $status[$data['status']] : '未知状态';
    }

    // 关联模板
    public function template()
    {
        return $this->belongsTo(ApprovalTemplate::class, 'template_id', 'id');
    }

    // 关联流程
    public function process()
    {
        return $this->belongsTo(ApprovalProcess::class, 'process_id', 'id');
    }

    // 关联申请人
    public function applyUser()
    {
        return $this->belongsTo(\app\model\SysUser::class, 'apply_user_id', 'id');
    }

    // 关联审批记录
    public function records()
    {
        return $this->hasMany(ApprovalRecord::class, 'instance_id', 'id')
            ->order('created_at', 'asc');
    }

    // 关联当前节点
    public function currentNodeInfo()
    {
        return $this->belongsTo(ApprovalNode::class, 'current_node', 'id');
    }

    // 关联请假申请
    public function leaveApplication()
    {
        return $this->hasOne(LeaveApplication::class, 'instance_id', 'id');
    }
}
