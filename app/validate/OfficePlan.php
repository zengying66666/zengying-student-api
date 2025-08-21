<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 科室计划验证器
 */
class OfficePlan extends Validate
{
    // 验证规则
    protected $rule = [
        'id' => 'require|number',
        'plan_id' => 'require|number',
        'task_name' => 'require|max:100',
        'start_time' => 'require|date',
        'end_time' => 'require|date|gt:start_time',
        'department_id' => 'require|number',
        'department_name' => 'require|max:50',
        'manager_id' => 'require|number',
        'manager_name' => 'require|max:50',
        'content' => 'max:2000',
        'status' => 'require|in:0,1',
        'feedback_content' => 'max:1000',
        'feedback_operator_id' => 'number',
        'feedback_operator' => 'max:50',
        'ids' => 'require|array',
        'tasks' => 'array',
        'tasks.*.content' => 'require|max:500',
        'tasks.*.order_num' => 'number',
        'feedbacks' => 'require|array',
        'feedbacks.*.task_id' => 'require|number',
        'feedbacks.*.content' => 'require|max:500',
        'operator_id' => 'require|number',
        'operator_name' => 'require|max:50',
    ];

    // 错误信息
    protected $message = [
        'id.require' => '计划ID不能为空',
        'id.number' => '计划ID必须为数字',
        'plan_id.require' => '计划ID不能为空',
        'plan_id.number' => '计划ID必须为数字',
        'task_name.require' => '任务名称不能为空',
        'task_name.max' => '任务名称最多不能超过100个字符',
        'start_time.require' => '开始时间不能为空',
        'start_time.date' => '开始时间格式不正确',
        'end_time.require' => '结束时间不能为空',
        'end_time.date' => '结束时间格式不正确',
        'end_time.gt' => '结束时间必须大于开始时间',
        'department_id.require' => '部门ID不能为空',
        'department_id.number' => '部门ID必须为数字',
        'department_name.require' => '部门名称不能为空',
        'department_name.max' => '部门名称最多不能超过50个字符',
        'manager_id.require' => '负责人ID不能为空',
        'manager_id.number' => '负责人ID必须为数字',
        'manager_name.require' => '负责人姓名不能为空',
        'manager_name.max' => '负责人姓名最多不能超过50个字符',
        'content.max' => '计划内容最多不能超过2000个字符',
        'status.require' => '状态不能为空',
        'status.in' => '状态值不正确',
        'feedback_content.max' => '反馈内容最多不能超过1000个字符',
        'feedback_operator_id.number' => '反馈操作人ID必须为数字',
        'feedback_operator.max' => '反馈操作人姓名最多不能超过50个字符',
        'ids.require' => 'ID列表不能为空',
        'ids.array' => 'ID列表必须为数组',
        'tasks.array' => '任务项列表必须为数组',
        'tasks.*.content.require' => '任务内容不能为空',
        'tasks.*.content.max' => '任务内容最多不能超过500个字符',
        'tasks.*.order_num.number' => '任务排序号必须为数字',
        'feedbacks.require' => '反馈列表不能为空',
        'feedbacks.array' => '反馈列表必须为数组',
        'feedbacks.*.task_id.require' => '任务项ID不能为空',
        'feedbacks.*.task_id.number' => '任务项ID必须为数字',
        'feedbacks.*.content.require' => '反馈内容不能为空',
        'feedbacks.*.content.max' => '反馈内容最多不能超过500个字符',
        'operator_id.require' => '操作人ID不能为空',
        'operator_id.number' => '操作人ID必须为数字',
        'operator_name.require' => '操作人姓名不能为空',
        'operator_name.max' => '操作人姓名最多不能超过50个字符',
    ];

    // 验证场景
    protected $scene = [
        'add' => ['task_name', 'start_time', 'end_time', 'department_id', 'department_name', 'manager_id', 'manager_name', 'content', 'tasks'],
        'update' => ['id', 'task_name', 'start_time', 'end_time', 'department_id', 'department_name', 'manager_id', 'manager_name', 'content', 'tasks'],
        'delete' => ['id'],
        'batch_delete' => ['ids'],
        'feedback' => ['plan_id', 'feedbacks', 'operator_id', 'operator_name'],
        'old_feedback' => ['id', 'feedback_content'],
    ];
}
