<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 实训基地验证器
 */
class TrainingBase extends Validate
{
    /**
     * 验证规则
     */
    protected $rule = [
        'id' => 'require|number',
        'type' => 'require|in:1,2,3',
        'name' => 'require|max:100',
        'department_id' => 'require|number',
        'introduction' => 'require|max:500',
        'capacity' => 'require|number|egt:0',
        'equipments' => 'array'
    ];

    /**
     * 错误消息
     */
    protected $message = [
        'id.require' => 'ID不能为空',
        'id.number' => 'ID必须是数字',
        'type.require' => '基地类型不能为空',
        'type.in' => '基地类型不正确',
        'name.require' => '基地名称不能为空',
        'name.max' => '基地名称不能超过100个字符',
        'department_id.require' => '所属部门不能为空',
        'department_id.number' => '所属部门ID必须是数字',
        'introduction.require' => '基地功能介绍不能为空',
        'introduction.max' => '基地功能介绍不能超过500个字符',
        'capacity.require' => '可容纳人数不能为空',
        'capacity.number' => '可容纳人数必须是数字',
        'capacity.egt' => '可容纳人数不能小于0',
        'equipments.array' => '设备设施清单格式不正确'
    ];

    /**
     * 验证场景
     */
    protected $scene = [
        'add' => ['type', 'name', 'department_id', 'introduction', 'capacity', 'equipments'],
        'edit' => ['id', 'type', 'name', 'department_id', 'introduction', 'capacity', 'equipments'],
        'delete' => ['id']
    ];
}
