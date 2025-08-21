<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 年级验证器
 */
class Grade extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'id' => 'require|number',
        'name' => 'require|max:50|unique:grade',
        'type' => 'require|max:20',
        'status' => 'require|in:0,1'
    ];

    /**
     * 错误消息
     * @var array
     */
    protected $message = [
        'id.require' => '年级ID不能为空',
        'id.number' => '年级ID必须是数字',
        'name.require' => '年级名称不能为空',
        'name.max' => '年级名称不能超过50个字符',
        'name.unique' => '年级名称已存在',
        'type.require' => '年级类型不能为空',
        'type.max' => '年级类型不能超过20个字符',
        'status.require' => '年级状态不能为空',
        'status.in' => '年级状态只能是0或1'
    ];

    /**
     * 验证场景
     * @var array
     */
    protected $scene = [
        'save' => ['name', 'type', 'status'],
        'update' => ['id', 'name', 'type', 'status'],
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
