<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 登录验证器
 */
class LoginValidate extends Validate
{
    /**
     * 定义验证规则
     * @var array
     */
    protected $rule = [
        'username' => 'require|max:50',
        'password' => 'require|max:100',
    ];

    /**
     * 定义错误信息
     * @var array
     */
    protected $message = [
        'username.require' => '用户名不能为空',
        'username.max'     => '用户名最多不能超过50个字符',
        'password.require' => '密码不能为空',
        'password.max'     => '密码最多不能超过100个字符',
    ];
}
