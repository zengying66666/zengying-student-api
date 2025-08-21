<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 请假类型验证器
 */
class LeaveTypeValidate extends Validate
{
    // 验证规则
    protected $rule = [
        'id' => 'require|number|gt:0',
        'name' => 'require|chsAlphaNum|length:2,50',
        'code' => 'require|alphaDash|length:2,30|unique:leave_type',
        'max_days' => 'require|number|egt:0',
        'require_proof' => 'require|boolean',
        'status' => 'require|in:0,1',
        'remark' => 'max:255',
    ];

    // 错误消息
    protected $message = [
        'id.require' => '请假类型ID不能为空',
        'id.number' => '请假类型ID必须为数字',
        'id.gt' => '请假类型ID必须大于0',
        'name.require' => '请假类型名称不能为空',
        'name.chsAlphaNum' => '请假类型名称只能包含汉字、字母和数字',
        'name.length' => '请假类型名称长度必须在2-50个字符之间',
        'code.require' => '请假类型编码不能为空',
        'code.alphaDash' => '请假类型编码只能包含字母、数字、下划线和破折号',
        'code.length' => '请假类型编码长度必须在2-30个字符之间',
        'code.unique' => '请假类型编码已存在',
        'max_days.require' => '最大请假天数不能为空',
        'max_days.number' => '最大请假天数必须为数字',
        'max_days.egt' => '最大请假天数必须大于等于0',
        'require_proof.require' => '是否需要证明材料不能为空',
        'require_proof.boolean' => '是否需要证明材料必须为布尔值',
        'status.require' => '状态不能为空',
        'status.in' => '状态值必须为0或1',
        'remark.max' => '备注不能超过255个字符',
    ];

    // 验证场景
    protected $scene = [
        'create' => ['name', 'code', 'max_days', 'require_proof', 'status', 'remark'],
        'update' => ['id', 'name', 'code', 'max_days', 'require_proof', 'status', 'remark'],
        'status' => ['id', 'status'],
    ];

    // ID验证场景
    public function sceneId()
    {
        return $this->only(['id']);
    }

    // 创建前的验证场景
    protected function sceneBeforeCreate()
    {
        return $this->only(['name', 'code', 'max_days', 'require_proof', 'status', 'remark']);
    }

    // 更新前验证场景
    protected function sceneBeforeUpdate()
    {
        return $this->remove('code', 'unique');
    }
}
