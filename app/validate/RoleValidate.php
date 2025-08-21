<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 角色验证器
 */
class RoleValidate extends Validate
{
    /**
     * 定义验证规则
     * @var array
     */
    protected $rule = [
        'name'     => 'require|max:50',
        'role_key' => 'require|max:50|unique:sys_role',
        'status'   => 'in:0,1',
        'sort'     => 'number|egt:0',
        'remark'   => 'max:255',
    ];

    /**
     * 定义错误信息
     * @var array
     */
    protected $message = [
        'name.require'     => '角色名称不能为空',
        'name.max'         => '角色名称最多不能超过50个字符',
        'role_key.require' => '角色标识不能为空',
        'role_key.max'     => '角色标识最多不能超过50个字符',
        'role_key.unique'  => '角色标识已存在',
        'status.in'        => '状态只能为0或1',
        'sort.number'      => '排序必须为数字',
        'sort.egt'         => '排序必须大于等于0',
        'remark.max'       => '备注最多不能超过255个字符',
    ];

    /**
     * 定义验证场景
     * @var array
     */
    protected $scene = [
        'create' => ['name', 'role_key', 'status', 'sort', 'remark'],
        'update' => ['name', 'status', 'sort', 'remark'],
    ];
}
