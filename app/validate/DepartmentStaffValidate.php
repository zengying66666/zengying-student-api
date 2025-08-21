<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 部门人员验证器
 */
class DepartmentStaffValidate extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'id'            => 'integer',
        'name'          => 'require|max:50',
        'department_id' => 'require|integer|checkDepartment',
        'office_id'     => 'integer|checkOffice',
        'position'      => 'max:100',
        'phone'         => 'mobile',
        'email'         => 'email',
        'entry_date'    => 'date',
        'status'        => 'in:0,1'
    ];

    /**
     * 错误信息
     * @var array
     */
    protected $message = [
        'id.integer'            => 'ID必须是整数',
        'name.require'          => '姓名不能为空',
        'name.max'              => '姓名长度不能超过50个字符',
        'department_id.require' => '所属部门不能为空',
        'department_id.integer' => '所属部门ID必须是整数',
        'office_id.integer'     => '所属科室ID必须是整数',
        'position.max'          => '职位长度不能超过100个字符',
        'phone.mobile'          => '联系电话格式错误',
        'email.email'           => '邮箱格式错误',
        'entry_date.date'       => '入职日期格式错误',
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
            'office_id',
            'position',
            'phone',
            'email',
            'entry_date',
            'status'
        ],
        'update' => [
            'id',
            'name',
            'department_id',
            'office_id',
            'position',
            'phone',
            'email',
            'entry_date',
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

    /**
     * 验证科室是否存在
     * @param int $value
     * @param array $data
     * @return bool|string
     */
    protected function checkOffice($value, $data)
    {
        // 如果科室ID不存在，则跳过
        if (empty($value)) {
            return true;
        }

        // 验证科室是否存在
        $office = \app\model\DepartmentOffice::where('id', $value)->where('status', 1)->find();
        if (!$office) {
            return '所属科室不存在或已禁用';
        }

        // 验证科室是否属于指定部门
        if ($office->department_id != $data['department_id']) {
            return '科室不属于所选部门';
        }

        return true;
    }
}
