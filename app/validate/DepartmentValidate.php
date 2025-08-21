<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 部门验证器
 */
class DepartmentValidate extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'id'             => 'integer',
        'name'           => 'require|max:100|unique:department',
        'manager_name'   => 'max:50',
        'manager_phone'  => 'mobile',
        'responsibility' => 'max:500',
        'parent_id'      => 'integer',
        'status'         => 'in:0,1'
    ];

    /**
     * 错误信息
     * @var array
     */
    protected $message = [
        'id.integer'            => 'ID必须是整数',
        'name.require'          => '部门名称不能为空',
        'name.max'              => '部门名称长度不能超过100个字符',
        'name.unique'           => '部门名称已存在',
        'manager_name.max'      => '负责人姓名长度不能超过50个字符',
        'manager_phone.mobile'  => '负责人联系方式格式错误',
        'responsibility.max'    => '部门职责长度不能超过500个字符',
        'parent_id.integer'     => '上级部门ID必须是整数',
        'status.in'             => '状态参数错误'
    ];

    /**
     * 验证场景
     * @var array
     */
    protected $scene = [
        'create' => [
            'name',
            'manager_name',
            'manager_phone',
            'responsibility',
            'parent_id',
            'status'
        ],
        'update' => [
            'id',
            'name',
            'manager_name',
            'manager_phone',
            'responsibility',
            'parent_id',
            'status'
        ],
        'status' => [
            'id',
            'status'
        ]
    ];
}
