<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 收费计划验证器
 */
class FeePlan extends Validate
{
    /**
     * 验证规则
     */
    protected $rule = [
        'id' => 'require|number',
        'fee_type_id' => 'require|number',
        'fee_name' => 'require|max:100',
        'amount' => 'require|float|gt:0',
        'start_time' => 'require|date',
        'end_time' => 'require|date',
        'remark' => 'max:500',
        'grade_ids' => 'array'
    ];

    /**
     * 错误消息
     */
    protected $message = [
        'id.require' => 'ID不能为空',
        'id.number' => 'ID必须是数字',
        'fee_type_id.require' => '收费类型不能为空',
        'fee_type_id.number' => '收费类型ID必须是数字',
        'fee_name.require' => '费用名称不能为空',
        'fee_name.max' => '费用名称不能超过100个字符',
        'amount.require' => '收费金额不能为空',
        'amount.float' => '收费金额必须是数字',
        'amount.gt' => '收费金额必须大于0',
        'start_time.require' => '收费开始时间不能为空',
        'start_time.date' => '收费开始时间格式不正确',
        'end_time.require' => '收费截止时间不能为空',
        'end_time.date' => '收费截止时间格式不正确',
        'remark.max' => '备注不能超过500个字符',
        'grade_ids.array' => '年级ID必须是数组格式'
    ];

    /**
     * 验证场景
     */
    protected $scene = [
        'add' => ['fee_type_id', 'fee_name', 'amount', 'start_time', 'end_time', 'remark', 'grade_ids'],
        'edit' => ['id', 'fee_type_id', 'fee_name', 'amount', 'start_time', 'end_time', 'remark', 'grade_ids'],
        'delete' => ['id']
    ];
}
