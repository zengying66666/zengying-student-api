<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 产品类型验证器
 */
class ProductTypeValidate extends Validate
{
    /**
     * 验证规则
     */
    protected $rule = [
        'id' => 'require|number',
        'name' => 'require|max:50|unique:product_type',
        'created_by' => 'require|max:50'
    ];

    /**
     * 错误消息
     */
    protected $message = [
        'id.require' => '产品类型ID不能为空',
        'id.number' => '产品类型ID必须为数字',
        'name.require' => '类型名称不能为空',
        'name.max' => '类型名称不能超过50个字符',
        'name.unique' => '类型名称已存在',
        'created_by.require' => '添加人不能为空',
        'created_by.max' => '添加人不能超过50个字符'
    ];

    /**
     * 验证场景
     */
    protected $scene = [
        'create' => ['name', 'created_by'],
        'update' => ['id', 'name']
    ];
}
