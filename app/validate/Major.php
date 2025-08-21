<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 专业验证器
 */
class Major extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'id' => 'require|number',
        'name' => 'require|max:100|unique:major',
        'code' => 'require|max:20|unique:major',
        'grade_id' => 'require|number',
        'parent_major' => 'max:100',
        'founding_year' => 'require|number|egt:1900|elt:2100',
        'training_objectives' => 'require|max:500',
        'status' => 'require|in:0,1'
    ];

    /**
     * 错误消息
     * @var array
     */
    protected $message = [
        'id.require' => '专业ID不能为空',
        'id.number' => '专业ID必须是数字',
        'name.require' => '专业名称不能为空',
        'name.max' => '专业名称不能超过100个字符',
        'name.unique' => '专业名称已存在',
        'code.require' => '专业代码不能为空',
        'code.max' => '专业代码不能超过20个字符',
        'code.unique' => '专业代码已存在',
        'grade_id.require' => '年级不能为空',
        'grade_id.number' => '年级ID必须是数字',
        'parent_major.max' => '所属专业不能超过100个字符',
        'founding_year.require' => '开设年份不能为空',
        'founding_year.number' => '开设年份必须是数字',
        'founding_year.egt' => '开设年份不能早于1900年',
        'founding_year.elt' => '开设年份不能晚于2100年',
        'training_objectives.require' => '培养目标不能为空',
        'training_objectives.max' => '培养目标不能超过500个字符',
        'status.require' => '状态不能为空',
        'status.in' => '状态只能是0或1'
    ];

    /**
     * 验证场景
     * @var array
     */
    protected $scene = [
        'save' => ['name', 'code', 'grade_id', 'parent_major', 'founding_year', 'training_objectives', 'status'],
        'update' => ['id', 'name', 'code', 'grade_id', 'parent_major', 'founding_year', 'training_objectives', 'status'],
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
