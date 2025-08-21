<?php

namespace app\model;

use think\Model;

class LeaveApplication extends Model
{
    // 设置表名
    protected $name = 'leave_application';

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

    // 添加销假相关字段
    protected $schema = [
        'id'             => 'int',
        'instance_id'    => 'int',
        'user_id'        => 'int',
        'leave_type'     => 'int',
        'start_time'     => 'datetime',
        'end_time'       => 'datetime',
        'days'           => 'float',
        'reason'         => 'string',
        'contact_info'   => 'string',
        'attachment'     => 'string',
        'status'         => 'int',
        'cancel_remark'  => 'string', // 销假备注
        'cancel_time'    => 'datetime', // 销假时间
        'cancel_by'      => 'int', // 销假人ID
        'created_at'     => 'datetime',
        'updated_at'     => 'datetime'
    ];

    // 请假类型获取器
    public function getLeaveTypeTextAttr($value, $data)
    {
        $types = [
            1 => '事假',
            2 => '病假',
            3 => '年假',
            4 => '调休',
            5 => '婚假',
            6 => '产假',
            7 => '其他'
        ];
        return isset($types[$data['leave_type']]) ? $types[$data['leave_type']] : '未知类型';
    }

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

    // 关联审批实例
    public function instance()
    {
        return $this->belongsTo(ApprovalInstance::class, 'instance_id', 'id');
    }

    // 关联申请人
    public function user()
    {
        return $this->belongsTo(\app\model\SysUser::class, 'user_id', 'id');
    }

    // 关联请假类型
    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class, 'leave_type', 'id');
    }

    // 关联销假人
    public function cancelUser()
    {
        return $this->belongsTo(\app\model\SysUser::class, 'cancel_by', 'id');
    }
}
