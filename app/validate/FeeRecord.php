<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 收费记录验证器
 */
class FeeRecord extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'id' => 'require|number',
        'student_id' => 'require|number',
        'student_name' => 'require|max:50',
        'class_id' => 'require|number',
        'class_name' => 'require|max:50',
        'grade_id' => 'require|number',
        'fee_type_id' => 'require|number',
        'fee_type' => 'require|max:50',
        'amount' => 'require|float|gt:0',
        'payment_method' => 'require|in:cash,bank,wechat,alipay,other',
        'remark' => 'max:200',
        'operator_id' => 'number',
        'operator_name' => 'max:50',
        'ids' => 'require|array',
        'finance_confirm' => 'require|in:0,1'
    ];

    /**
     * 错误消息
     * @var array
     */
    protected $message = [
        'id.require' => 'ID不能为空',
        'id.number' => 'ID必须是数字',
        'student_id.require' => '学生ID不能为空',
        'student_id.number' => '学生ID必须是数字',
        'student_name.require' => '学生姓名不能为空',
        'student_name.max' => '学生姓名不能超过50个字符',
        'class_id.require' => '班级不能为空',
        'class_id.number' => '班级ID必须是数字',
        'class_name.require' => '班级名称不能为空',
        'class_name.max' => '班级名称不能超过50个字符',
        'grade_id.require' => '年级不能为空',
        'grade_id.number' => '年级ID必须是数字',
        'fee_type_id.require' => '费用类型不能为空',
        'fee_type_id.number' => '费用类型ID必须是数字',
        'fee_type.require' => '费用类型不能为空',
        'fee_type.max' => '费用类型名称不能超过50个字符',
        'amount.require' => '金额不能为空',
        'amount.float' => '金额必须为浮点数',
        'amount.gt' => '金额必须大于0',
        'payment_method.require' => '支付方式不能为空',
        'payment_method.in' => '支付方式不正确',
        'remark.max' => '备注不能超过200个字符',
        'operator_id.number' => '操作人ID必须是数字',
        'operator_name.max' => '操作人姓名不能超过50个字符',
        'ids.require' => '记录ID列表不能为空',
        'ids.array' => '记录ID列表必须是数组',
        'finance_confirm.require' => '财务确认状态不能为空',
        'finance_confirm.in' => '财务确认状态只能为0或1'
    ];

    /**
     * 验证场景
     * @var array
     */
    protected $scene = [
        'add' => [
            'student_id',
            'student_name',
            'class_id',
            'class_name',
            'grade_id',
            'fee_type_id',
            'fee_type',
            'amount',
            'payment_method',
            'remark'
        ],
        'edit' => [
            'id',
            'student_id',
            'student_name',
            'class_id',
            'class_name',
            'grade_id',
            'fee_type_id',
            'fee_type',
            'amount',
            'payment_method',
            'remark'
        ],
        'finance_confirm' => [
            'ids',
            'finance_confirm'
        ]
    ];
}
