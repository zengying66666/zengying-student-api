<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 课程表验证器
 */
class Schedule extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'id' => 'require|number',
        'class_id' => 'require|number',
        'date' => 'require|date',
        'daily_course_id' => 'require|number',
        'course_id' => 'require|number',
        'teacher_id' => 'require|number',
        'remark' => 'max:255'
    ];

    /**
     * 错误消息
     * @var array
     */
    protected $message = [
        'id.require' => '课程表ID不能为空',
        'id.number' => '课程表ID必须是数字',
        'class_id.require' => '班级ID不能为空',
        'class_id.number' => '班级ID必须是数字',
        'date.require' => '日期不能为空',
        'date.date' => '日期格式不正确',
        'daily_course_id.require' => '日课程ID不能为空',
        'daily_course_id.number' => '日课程ID必须是数字',
        'course_id.require' => '课程ID不能为空',
        'course_id.number' => '课程ID必须是数字',
        'teacher_id.require' => '教师ID不能为空',
        'teacher_id.number' => '教师ID必须是数字',
        'remark.max' => '备注不能超过255个字符'
    ];

    /**
     * 验证场景
     * @var array
     */
    protected $scene = [
        'save' => ['class_id', 'date', 'daily_course_id', 'course_id', 'teacher_id', 'remark'],
        'update' => ['id', 'class_id', 'date', 'daily_course_id', 'course_id', 'teacher_id', 'remark'],
        'delete' => ['id'],
        'batchSave' => ['schedule_items'],
        'batchDelete' => ['ids']
    ];

    /**
     * 批量保存场景
     * 
     * @return \think\Validate
     */
    public function sceneBatchSave()
    {
        return $this->append('schedule_items', 'require|array');
    }

    /**
     * 批量删除场景
     * 
     * @return \think\Validate
     */
    public function sceneBatchDelete()
    {
        return $this->append('ids', 'require|array');
    }
}
