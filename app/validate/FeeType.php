<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 费用类型验证器
 */
class FeeType extends Validate
{
    // 验证规则
    protected $rule = [
        'id' => 'require|number',
        'name' => 'require|max:50|unique:fee_type,name^id,is_deleted=0',
        'creator' => 'max:50',
    ];

    // 错误信息
    protected $message = [
        'id.require' => 'ID不能为空',
        'id.number' => 'ID必须为数字',
        'name.require' => '费用类型名称不能为空',
        'name.max' => '费用类型名称最多不能超过50个字符',
        'name.unique' => '费用类型名称已存在',
        'creator.max' => '添加人最多不能超过50个字符',
    ];

    // 验证场景
    protected $scene = [
        'add' => ['name', 'creator'],
        'edit' => ['id', 'name', 'creator'],
        'delete' => ['id'],
    ];
}
