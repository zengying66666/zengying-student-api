<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 小程序权限项验证器
 */
class AppPermissionItem extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'id' => 'integer|>=:1',
        'permission_code' => 'require|max:50|alphaNum',
        'permission_name' => 'require|max:50',
        'description' => 'max:255',
        'status' => 'require|in:0,1'
    ];

    /**
     * 错误提示
     * @var array
     */
    protected $message = [
        'permission_code.require' => '权限编码不能为空',
        'permission_code.max' => '权限编码最多不能超过50个字符',
        'permission_code.alphaNum' => '权限编码只能是字母和数字',
        'permission_name.require' => '权限名称不能为空',
        'permission_name.max' => '权限名称最多不能超过50个字符',
        'description.max' => '权限描述最多不能超过255个字符',
        'status.require' => '状态不能为空',
        'status.in' => '状态值只能是0或1'
    ];

    /**
     * 验证场景
     * @var array
     */
    protected $scene = [
        'save' => ['permission_code', 'permission_name', 'description', 'status'],
        'update' => ['id', 'permission_name', 'description', 'status'],
        'delete' => ['id'],
        'read' => ['id'],
        'updateStatus' => ['id', 'status']
    ];
}
