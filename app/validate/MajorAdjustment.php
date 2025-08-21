<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 专业调整验证器
 */
class MajorAdjustment extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'id' => 'require|number',
        'apply_user' => 'require|max:50',
        // 'apply_user_id' => 'require',
        'adjustment_type' => 'require|in:1,2,3',
        'major_id' => 'number',
        'new_major' => 'require|array',
        'included_courses' => 'max:1000',
        'approval_status' => 'in:0,1,2',
        'approval_opinion' => 'max:500'
    ];

    /**
     * 错误消息
     * @var array
     */
    protected $message = [
        'id.require' => 'ID不能为空',
        'id.number' => 'ID必须是数字',
        'apply_user.require' => '申请人不能为空',
        'apply_user.max' => '申请人名称不能超过50个字符',
        // 'apply_user_id.require' => '申请人ID不能为空',
        'adjustment_type.require' => '调整类型不能为空',
        'adjustment_type.in' => '调整类型参数错误',
        'major_id.number' => '专业ID必须是数字',
        'new_major.require' => '新专业信息不能为空',
        'new_major.array' => '新专业信息格式错误',
        'included_courses.max' => '包含课程不能超过1000个字符',
        'approval_status.in' => '审批状态参数错误',
        'approval_opinion.max' => '审批意见不能超过500个字符'
    ];

    /**
     * 验证场景
     * @var array
     */
    protected $scene = [
        'submit' => ['apply_user', 'adjustment_type', 'major_id', 'new_major', 'included_courses'],
        'update' => ['id', 'adjustment_type', 'major_id', 'new_major', 'included_courses'],
        'delete' => ['id'],
        'approve' => ['id', 'approval_status', 'approval_opinion'],
        'withdraw' => ['id']
    ];
}
