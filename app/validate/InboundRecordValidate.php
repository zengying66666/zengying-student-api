<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 入库记录验证器
 */
class InboundRecordValidate extends Validate
{
    /**
     * 验证规则
     */
    protected $rule = [
        'id' => 'require|number',
        'product_type_id' => 'require|number',
        'product_name' => 'require|max:100',
        'product_model' => 'require|max:100',
        'specification' => 'require|max:255',
        'quantity' => 'require|number|gt:0',
        'unit' => 'require|max:20',
        'purchaser' => 'require|max:50',
        'purchase_time' => 'require|date',
        'inbound_user' => 'require|max:50',
        'remark' => 'max:500'
    ];

    /**
     * 错误消息
     */
    protected $message = [
        'id.require' => '入库记录ID不能为空',
        'id.number' => '入库记录ID必须为数字',
        'product_type_id.require' => '产品类型不能为空',
        'product_type_id.number' => '产品类型ID必须为数字',
        'product_name.require' => '产品名称不能为空',
        'product_name.max' => '产品名称不能超过100个字符',
        'product_model.require' => '产品型号不能为空',
        'product_model.max' => '产品型号不能超过100个字符',
        'specification.require' => '产品规格不能为空',
        'specification.max' => '产品规格不能超过255个字符',
        'quantity.require' => '产品数量不能为空',
        'quantity.number' => '产品数量必须为数字',
        'quantity.gt' => '产品数量必须大于0',
        'unit.require' => '产品单位不能为空',
        'unit.max' => '产品单位不能超过20个字符',
        'purchaser.require' => '采购人不能为空',
        'purchaser.max' => '采购人不能超过50个字符',
        'purchase_time.require' => '采购时间不能为空',
        'purchase_time.date' => '采购时间格式不正确',
        'inbound_user.require' => '入库员不能为空',
        'inbound_user.max' => '入库员不能超过50个字符',
        'remark.max' => '备注不能超过500个字符'
    ];

    /**
     * 验证场景
     */
    protected $scene = [
        'create' => ['product_type_id', 'product_name', 'product_model', 'specification', 'quantity', 'unit', 'purchaser', 'purchase_time', 'inbound_user', 'remark'],
        'update' => ['id', 'product_type_id', 'product_name', 'product_model', 'specification', 'quantity', 'unit', 'purchaser', 'purchase_time', 'inbound_user', 'remark']
    ];
}
