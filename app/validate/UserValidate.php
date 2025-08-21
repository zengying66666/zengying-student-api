<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 用户验证器
 */
class UserValidate extends Validate
{
    /**
     * 定义验证规则
     * @var array
     */
    protected $rule = [
        'username'        => 'require|max:50|unique:sys_user',
        'password'        => 'require|max:100',
        'realname'        => 'max:50',
        'email'           => 'email|max:100',
        'mobile'          => 'mobile|max:20',
        'status'          => 'in:0,1',
        'department_id'   => 'number',
        'position'        => 'max:50',
        'remark'          => 'max:255',
        'is_middle_leader' => 'in:0,1',
        'id_card'         => 'max:18|idCard',
    ];

    /**
     * 定义错误信息
     * @var array
     */
    protected $message = [
        'username.require'  => '用户名不能为空',
        'username.max'      => '用户名最多不能超过50个字符',
        'username.unique'   => '用户名已存在',
        'password.require'  => '密码不能为空',
        'password.max'      => '密码最多不能超过100个字符',
        'realname.max'      => '真实姓名最多不能超过50个字符',
        'email.email'       => '邮箱格式不正确',
        'email.max'         => '邮箱最多不能超过100个字符',
        'mobile.mobile'     => '手机号格式不正确',
        'mobile.max'        => '手机号最多不能超过20个字符',
        'status.in'         => '状态只能为0或1',
        'department_id.number' => '部门ID必须为数字',
        'position.max'      => '职位最多不能超过50个字符',
        'remark.max'        => '备注最多不能超过255个字符',
        'is_middle_leader.in' => '中层领导标识只能为0或1',
        'id_card.max'       => '身份证号最多不能超过18个字符',
        'id_card.idCard'    => '身份证号格式不正确',
    ];

    /**
     * 定义验证场景
     * @var array
     */
    protected $scene = [
        'create' => ['username', 'password', 'realname', 'email', 'mobile', 'status', 'department_id', 'position', 'remark', 'is_middle_leader', 'id_card'],
        'update' => ['realname', 'email', 'mobile', 'status', 'department_id', 'position', 'remark', 'is_middle_leader', 'id_card'],
        'password' => ['password'],
    ];

    /**
     * 身份证号验证规则
     * 
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    protected function idCard($value, $rule, $data = [])
    {
        if (empty($value)) {
            return true;
        }

        // 18位身份证号码验证正则
        $pattern = '/^[1-9]\d{5}(19|20)\d{2}(0[1-9]|1[0-2])(0[1-9]|[1-2]\d|3[0-1])\d{3}(\d|X|x)$/';

        if (!preg_match($pattern, $value)) {
            return '身份证号格式不正确';
        }

        return true;
    }
}
