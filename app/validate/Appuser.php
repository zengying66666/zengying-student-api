<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 小程序用户验证器
 */
class Appuser extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'id' => 'integer|>=:1',
        'name' => 'require|max:50',
        'stuId' => 'integer|>=:0',
        'teaId' => 'integer|>=:0',
        'phone' => 'mobile',
        'ifUser' => 'require|in:1,2',
        'ifTeaType' => 'in:0,1,2',
        'isdelete' => 'in:0,1',
        'roleIds' => 'array'
    ];

    /**
     * 错误提示
     * @var array
     */
    protected $message = [
        'name.require' => '姓名不能为空',
        'name.max' => '姓名最多不能超过50个字符',
        'phone.mobile' => '手机号格式不正确',
        'ifUser.require' => '用户类型不能为空',
        'ifUser.in' => '用户类型只能是家长或教职工',
        'ifTeaType.in' => '教职工类型不正确',
        'isdelete.in' => '删除状态不正确'
    ];

    /**
     * 验证场景
     * @var array
     */
    protected $scene = [
        'save' => ['name', 'stuId', 'teaId', 'phone', 'ifUser', 'ifTeaType', 'roleIds'],
        'update' => ['id', 'name', 'stuId', 'teaId', 'phone', 'ifUser', 'ifTeaType', 'roleIds'],
        'delete' => ['id'],
        'read' => ['id']
    ];
}
