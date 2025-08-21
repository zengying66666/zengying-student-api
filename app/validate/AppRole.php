<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 小程序角色验证器
 */
class AppRole extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'id' => 'integer|>=:1',
        'role_name' => 'require|max:50',
        'description' => 'max:255',
        'status' => 'in:0,1',
        'permissionIds' => 'array'
    ];

    /**
     * 错误提示
     * @var array
     */
    protected $message = [
        'role_name.require' => '角色名称不能为空',
        'role_name.max' => '角色名称最多不能超过50个字符',
        'description.max' => '角色描述最多不能超过255个字符',
        'status.in' => '状态只能是0或1'
    ];

    /**
     * 验证场景
     * @var array
     */
    protected $scene = [
        'save' => ['role_name', 'description', 'status'],
        'update' => ['id', 'role_name', 'description', 'status'],
        'delete' => ['id'],
        'read' => ['id'],
        'updateStatus' => ['id', 'status'],
        'assignPermissions' => ['id', 'permissionIds']
    ];
}
