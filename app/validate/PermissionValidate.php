<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 权限验证器
 */
class PermissionValidate extends Validate
{
    /**
     * 定义验证规则
     * @var array
     */
    protected $rule = [
        'name'        => 'require|max:50',
        'code'        => 'require|max:100|unique:sys_permission',
        'type'        => 'require|in:0,1,2',
        'parent_id'   => 'number',
        'module_id'   => 'number',
        'module_name' => 'max:50',
        'menu_id'     => 'number',
        'menu_name'   => 'max:50',
        'description' => 'max:255',
        'status'      => 'in:0,1',
    ];

    /**
     * 定义错误信息
     * @var array
     */
    protected $message = [
        'name.require'    => '权限名称不能为空',
        'name.max'        => '权限名称最多不能超过50个字符',
        'code.require'    => '权限标识码不能为空',
        'code.max'        => '权限标识码最多不能超过100个字符',
        'code.unique'     => '权限标识码已存在',
        'type.require'    => '权限类型不能为空',
        'type.in'         => '权限类型只能为0、1或2',
        'parent_id.number' => '父权限ID必须为数字',
        'module_id.number' => '模块ID必须为数字',
        'module_name.max' => '模块名称最多不能超过50个字符',
        'menu_id.number'  => '菜单ID必须为数字',
        'menu_name.max'   => '菜单名称最多不能超过50个字符',
        'description.max' => '权限描述最多不能超过255个字符',
        'status.in'       => '状态只能为0或1',
    ];

    /**
     * 定义验证场景
     * @var array
     */
    protected $scene = [
        'create' => ['name', 'code', 'type', 'parent_id', 'module_id', 'module_name', 'menu_id', 'menu_name', 'description', 'status'],
        'update' => ['name', 'type', 'parent_id', 'module_id', 'module_name', 'menu_id', 'menu_name', 'description', 'status'],
    ];
}
