<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 小程序权限分配验证器
 */
class AppPermissionAssign extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'role_id' => 'require|integer|>=:1',
        'permission_ids' => 'require|array',
        'userId' => 'integer|>=:1',
        'roleIds' => 'array'
    ];

    /**
     * 错误提示
     * @var array
     */
    protected $message = [
        'role_id.require' => '角色ID不能为空',
        'role_id.integer' => '角色ID必须为整数',
        'role_id.>=:1' => '角色ID必须大于0',
        'permission_ids.require' => '权限ID列表不能为空',
        'permission_ids.array' => '权限ID列表必须为数组',
        'userId.integer' => '用户ID必须为整数',
        'userId.>=:1' => '用户ID必须大于0',
        'roleIds.array' => '角色ID列表必须为数组'
    ];

    /**
     * 验证场景
     * @var array
     */
    protected $scene = [
        'assignPermissions' => ['role_id', 'permission_ids'],
        'assignRoles' => ['userId', 'roleIds']
    ];
}
