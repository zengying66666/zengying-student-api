<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 部门科室验证器
 */
class DepartmentOfficeValidate extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'id'             => 'integer',
        'name'           => 'require|max:100',
        'department_id'  => 'require|integer|checkDepartment',
        'manager_name'   => 'max:50',
        'manager_phone'  => 'mobile',
        'responsibility' => 'max:500',
        'status'         => 'in:0,1'
    ];

    /**
     * 错误信息
     * @var array
     */
    protected $message = [
        'id.integer'            => 'ID必须是整数',
        'name.require'          => '科室名称不能为空',
        'name.max'              => '科室名称长度不能超过100个字符',
        'department_id.require' => '所属部门不能为空',
        'department_id.integer' => '所属部门ID必须是整数',
        'manager_name.max'      => '负责人姓名长度不能超过50个字符',
        'manager_phone.mobile'  => '负责人联系方式格式错误',
        'responsibility.max'    => '科室职责长度不能超过500个字符',
        'status.in'             => '状态参数错误'
    ];

    /**
     * 验证场景
     * @var array
     */
    protected $scene = [
        'create' => [
            'name',
            'department_id',
            'manager_name',
            'manager_phone',
            'responsibility',
            'status'
        ],
        'update' => [
            'id',
            'name',
            'department_id',
            'manager_name',
            'manager_phone',
            'responsibility',
            'status'
        ],
        'status' => [
            'id',
            'status'
        ]
    ];

    /**
     * 验证部门是否存在
     * @param int $value
     * @return bool|string
     */
    protected function checkDepartment($value)
    {
        // 验证部门是否存在
        $department = \app\model\Department::where('id', $value)->where('status', 1)->find();
        if (!$department) {
            return '所属部门不存在或已禁用';
        }
        return true;
    }
}
