<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 实训基地使用登记验证器
 */
class TrainingBaseUsage extends Validate
{
    /**
     * 验证规则
     */
    protected $rule = [
        'id' => 'require|number',
        'training_base_id' => 'require|number',
        'use_start_time' => 'date',
        'use_end_time' => 'date|egt:use_start_time',
        'use_time' => 'require|date',
        'time_id' => 'require|number',
        'use_course' => 'max:255',
        'purpose' => 'require|max:200',
        'student_count' => 'require|number|egt:1',
        'teacher_id' => 'require|number',
        'class_ids' => 'require|array',
        'status' => 'number|in:0,1,2',
        'remarks' => 'max:500'
    ];

    /**
     * 错误消息
     */
    protected $message = [
        'id.require' => 'ID不能为空',
        'id.number' => 'ID必须是数字',
        'training_base_id.require' => '实训基地不能为空',
        'training_base_id.number' => '实训基地ID必须是数字',
        'use_start_time.date' => '使用开始时间格式不正确',
        'use_end_time.date' => '使用结束时间格式不正确',
        'use_end_time.egt' => '使用结束时间必须大于或等于开始时间',
        'use_time.require' => '使用日期不能为空',
        'use_time.date' => '使用日期格式不正确',
        'time_id.require' => '课程时间不能为空',
        'time_id.number' => '课程时间ID必须是数字',
        'use_course.max' => '课程名称不能超过255个字符',
        'purpose.require' => '使用目的不能为空',
        'purpose.max' => '使用目的不能超过200个字符',
        'student_count.require' => '学生人数不能为空',
        'student_count.number' => '学生人数必须是数字',
        'student_count.egt' => '学生人数必须大于或等于1',
        'teacher_id.require' => '负责教师不能为空',
        'teacher_id.number' => '负责教师ID必须是数字',
        'class_ids.require' => '使用班级不能为空',
        'class_ids.array' => '使用班级必须是数组',
        'status.number' => '状态必须是数字',
        'status.in' => '状态值不正确',
        'remarks.max' => '备注不能超过500个字符'
    ];

    /**
     * 验证场景
     */
    protected $scene = [
        'add' => ['training_base_id', 'use_time', 'time_id', 'use_course', 'purpose', 'student_count', 'teacher_id', 'class_ids'],
        'edit' => ['id', 'training_base_id', 'use_time', 'time_id', 'use_course', 'purpose', 'student_count', 'teacher_id', 'class_ids'],
        'delete' => ['id'],
        'approve' => ['id', 'status', 'remarks']
    ];
}
