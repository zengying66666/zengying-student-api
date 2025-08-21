<?php

namespace app\validate;

use think\Validate;

class ApprovalNode extends Validate
{
    protected $rule = [
        'name'         => 'require|max:50',
        'processId'    => 'require|number',
        'type'         => 'require|in:1,2',
        'approverType' => 'require|in:1,2,3',
        'approvalType' => 'in:1,2',
        'approverIds'  => 'array|checkApproverIds',
        'roleIds'      => 'array|checkRoleIds',
        'departmentIds' => 'array|checkDepartmentIds',
        'sort'         => 'number',
        'status'       => 'in:0,1',
    ];

    protected $message = [
        'name.require'         => '节点名称不能为空',
        'name.max'             => '节点名称最多50个字符',
        'processId.require'    => '流程ID不能为空',
        'processId.number'     => '流程ID必须是数字',
        'type.require'         => '节点类型不能为空',
        'type.in'              => '节点类型只能是1(审批)或2(抄送)',
        'approverType.require' => '审批人类型不能为空',
        'approverType.in'      => '审批人类型只能是1(指定人员)、2(指定角色)或3(部门主管)',
        'approvalType.in'      => '审批类型只能是1(会签)或2(或签)',
        'sort.number'          => '排序必须是数字',
        'status.in'            => '状态只能是0(禁用)或1(启用)',
    ];

    // 验证场景
    protected $scene = [
        'create' => ['name', 'processId', 'type', 'approverType', 'approvalType', 'approverIds', 'roleIds', 'departmentIds', 'sort', 'status'],
        'update' => ['name', 'type', 'approverType', 'approvalType', 'approverIds', 'roleIds', 'departmentIds', 'sort', 'status'],
    ];

    // 自定义验证规则：指定人员时，approverIds不能为空
    protected function checkApproverIds($value, $rule, $data)
    {
        if ($data['approverType'] == 1 && empty($value)) {
            return '指定人员时，审批人不能为空';
        }
        return true;
    }

    // 自定义验证规则：指定角色时，roleIds不能为空
    protected function checkRoleIds($value, $rule, $data)
    {
        if ($data['approverType'] == 2 && empty($value)) {
            return '指定角色时，角色不能为空';
        }
        return true;
    }

    // 自定义验证规则：部门主管时，departmentIds不能为空
    protected function checkDepartmentIds($value, $rule, $data)
    {
        if ($data['approverType'] == 3 && empty($value)) {
            return '指定部门主管时，部门不能为空';
        }
        return true;
    }
}
