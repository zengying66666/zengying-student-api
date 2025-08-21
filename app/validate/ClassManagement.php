<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 班级验证器
 */
class ClassManagement extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'id' => 'require|number',
        'name' => 'require|max:50|unique:class',
        'grade_id' => 'require|number',
        'major_id' => 'require|number',
        'head_teacher_id' => 'number',
        'counselor_id' => 'number',
        'college_id' => 'number',
        'student_count' => 'number',
        'status' => 'require|in:0,1'
    ];

    /**
     * 错误消息
     * @var array
     */
    protected $message = [
        'id.require' => '班级ID不能为空',
        'id.number' => '班级ID必须是数字',
        'name.require' => '班级名称不能为空',
        'name.max' => '班级名称不能超过50个字符',
        'name.unique' => '班级名称已存在',
        'grade_id.require' => '年级不能为空',
        'grade_id.number' => '年级ID必须是数字',
        'major_id.require' => '专业不能为空',
        'major_id.number' => '专业ID必须是数字',
        'head_teacher_id.number' => '班主任ID必须是数字',
        'counselor_id.number' => '辅导员ID必须是数字',
        'college_id.number' => '学院ID必须是数字',
        'student_count.number' => '学生人数必须是数字',
        'status.require' => '状态不能为空',
        'status.in' => '状态只能是0或1'
    ];

    /**
     * 验证场景
     * @var array
     */
    protected $scene = [
        'save' => ['name', 'grade_id', 'major_id', 'head_teacher_id', 'counselor_id', 'college_id', 'student_count', 'status'],
        'update' => ['id', 'name', 'grade_id', 'major_id', 'head_teacher_id', 'counselor_id', 'college_id', 'student_count', 'status'],
        'delete' => ['id'],
        'updateStatus' => ['id', 'status'],
        'batchDelete' => ['ids']
    ];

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
