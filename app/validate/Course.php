<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 课程验证器
 */
class Course extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'id' => 'require|number',
        'name' => 'require|max:100',
        'code' => 'require|max:20',
        'grade_id' => 'require|number',
        'major_id' => 'require|number',
        'category' => 'require|max:50',
        'nature' => 'require|in:1,2,3',
        'credit' => 'require|float|egt:0',
        'hours' => 'require|number|egt:0',
        'semester' => 'require|max:50',
        'status' => 'require|in:0,1'
    ];

    /**
     * 错误消息
     * @var array
     */
    protected $message = [
        'id.require' => '课程ID不能为空',
        'id.number' => '课程ID必须是数字',
        'name.require' => '课程名称不能为空',
        'name.max' => '课程名称不能超过100个字符',
        'code.require' => '课程代码不能为空',
        'code.max' => '课程代码不能超过20个字符',
        'grade_id.require' => '年级不能为空',
        'grade_id.number' => '年级ID必须是数字',
        'major_id.require' => '专业不能为空',
        'major_id.number' => '专业ID必须是数字',
        'category.require' => '学科门类不能为空',
        'category.max' => '学科门类不能超过50个字符',
        'nature.require' => '课程性质不能为空',
        'nature.in' => '课程性质参数错误',
        'credit.require' => '学分不能为空',
        'credit.float' => '学分必须是数字',
        'credit.egt' => '学分必须大于或等于0',
        'hours.require' => '学时不能为空',
        'hours.number' => '学时必须是整数',
        'hours.egt' => '学时必须大于或等于0',
        'semester.require' => '开课学期不能为空',
        'semester.max' => '开课学期不能超过50个字符',
        'status.require' => '状态不能为空',
        'status.in' => '状态只能是0或1'
    ];

    /**
     * 验证场景
     * @var array
     */
    protected $scene = [
        'save' => ['name', 'code', 'grade_id', 'major_id', 'category', 'nature', 'credit', 'hours', 'semester', 'status'],
        'update' => ['id', 'name', 'code', 'grade_id', 'major_id', 'category', 'nature', 'credit', 'hours', 'semester', 'status'],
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
