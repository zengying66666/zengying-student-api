<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 资产信息验证器
 */
class AssetInfoValidate extends Validate
{
    /**
     * 验证规则
     */
    protected $rule = [
        'id' => 'require|number',
        'name' => 'require|max:100',
        'department_id' => 'require|number',
        'model' => 'require|max:100',
        'specification' => 'require|max:255',
        'quantity' => 'require|number|gt:0',
        'available_quantity' => 'number|egt:0',
        'unit' => 'require|max:20',
        'location' => 'require|max:255',
        'user' => 'require|max:50',
        'issue_time' => 'require|date',
        'status' => 'number|in:1,2,3',
        'remark' => 'max:500'
    ];

    /**
     * 错误消息
     */
    protected $message = [
        'id.require' => '资产ID不能为空',
        'id.number' => '资产ID必须为数字',
        'name.require' => '资产名称不能为空',
        'name.max' => '资产名称不能超过100个字符',
        'department_id.require' => '所属部门不能为空',
        'department_id.number' => '所属部门ID必须为数字',
        'model.require' => '型号不能为空',
        'model.max' => '型号不能超过100个字符',
        'specification.require' => '规格不能为空',
        'specification.max' => '规格不能超过255个字符',
        'quantity.require' => '数量不能为空',
        'quantity.number' => '数量必须为数字',
        'quantity.gt' => '数量必须大于0',
        'available_quantity.number' => '可用数量必须为数字',
        'available_quantity.egt' => '可用数量必须大于等于0',
        'unit.require' => '单位不能为空',
        'unit.max' => '单位不能超过20个字符',
        'location.require' => '存放地点不能为空',
        'location.max' => '存放地点不能超过255个字符',
        'user.require' => '使用人不能为空',
        'user.max' => '使用人不能超过50个字符',
        'issue_time.require' => '领用时间不能为空',
        'issue_time.date' => '领用时间格式不正确',
        'status.number' => '状态必须为数字',
        'status.in' => '状态值不正确',
        'remark.max' => '备注不能超过500个字符',
    ];

    /**
     * 验证场景
     */
    protected $scene = [
        'create' => ['name', 'department_id', 'model', 'specification', 'quantity', 'available_quantity', 'unit', 'location', 'user', 'issue_time', 'status', 'remark'],
        'update' => ['id', 'name', 'department_id', 'model', 'specification', 'quantity', 'available_quantity', 'unit', 'location', 'user', 'issue_time', 'status', 'remark'],
    ];
}
