<?php

namespace app\controller\approval;

use app\BaseController;
use app\model\ApprovalNode;
use app\model\ApprovalProcess;
use think\Request;

class NodeController extends BaseController
{
    /**
     * 获取审批节点列表
     * @param Request $request
     * @return \think\Response
     */
    public function list(Request $request)
    {
        $page = $request->param('page', 1, 'intval');
        $pageSize = $request->param('pageSize', 10, 'intval');
        $processId = $request->param('processId', '', 'intval');
        $name = $request->param('name', '');
        $status = $request->param('status', '', 'intval');

        $query = ApprovalNode::where('1=1');

        if (!empty($name)) {
            $query->where('name', 'like', "%{$name}%");
        }

        if ($processId !== '') {
            $query->where('process_id', $processId);
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        $total = $query->count();
        $list = $query->with(['process' => function ($query) {
            $query->field('id,name');
        }])
            ->page($page, $pageSize)
            ->order('process_id', 'asc')
            ->order('sort', 'asc')
            ->select()
            ->append(['type_text', 'approver_type_text', 'status_text'])
            ->toArray();

        // 处理返回结果
        foreach ($list as &$item) {
            $item['processName'] = $item['process']['name'] ?? '';
            unset($item['process']);
        }

        return json([
            'code' => 0,
            'message' => '获取成功',
            'data' => [
                'list' => $list,
                'total' => $total,
                'page' => $page,
                'pageSize' => $pageSize
            ]
        ]);
    }

    /**
     * 获取审批节点详情
     * @param int $id
     * @return \think\Response
     */
    public function read($id)
    {
        $node = ApprovalNode::where('id', $id)->find();

        if (!$node) {
            return json([
                'code' => 1,
                'message' => '节点不存在'
            ]);
        }

        // 获取审批人信息
        $approvers = [];
        if ($node->approver_type == 1 && !empty($node->approver_ids)) {
            $approverIds = explode(',', $node->approver_ids);
            $users = \app\model\SysUser::whereIn('id', $approverIds)->select();
            foreach ($users as $user) {
                $approvers[] = [
                    'id' => $user->id,
                    'name' => $user->realname
                ];
            }
        }

        // 获取角色信息
        $roles = [];
        if ($node->approver_type == 2 && !empty($node->role_ids)) {
            $roleIds = explode(',', $node->role_ids);
            $roleList = \app\model\SysRole::whereIn('id', $roleIds)->select();
            foreach ($roleList as $role) {
                $roles[] = [
                    'id' => $role->id,
                    'name' => $role->name
                ];
            }
        }

        // 获取部门信息
        $departments = [];
        if ($node->approver_type == 3 && !empty($node->department_ids)) {
            $departmentIds = explode(',', $node->department_ids);
            $departmentList = \app\model\Department::whereIn('id', $departmentIds)->select();
            foreach ($departmentList as $dept) {
                $departments[] = [
                    'id' => $dept->id,
                    'name' => $dept->name
                ];
            }
        }

        return json([
            'code' => 0,
            'message' => '获取成功',
            'data' => [
                'id' => $node->id,
                'name' => $node->name,
                'processId' => $node->process_id,
                'type' => $node->type,
                'typeText' => $node->type_text,
                'approverType' => $node->approver_type,
                'approverTypeText' => $node->approver_type_text,
                'approvalType' => $node->approval_type ?? 2,
                'approvalTypeText' => $node->approval_type_text ?? '或签(一人同意即可)',
                'approverIds' => $node->approver_ids ? explode(',', $node->approver_ids) : [],
                'roleIds' => $node->role_ids ? explode(',', $node->role_ids) : [],
                'departmentIds' => $node->department_ids ? explode(',', $node->department_ids) : [],
                'approvers' => $approvers,
                'roles' => $roles,
                'departments' => $departments,
                'sort' => $node->sort,
                'status' => $node->status,
                'remark' => $node->remark,
                'createdAt' => $node->created_at,
                'updatedAt' => $node->updated_at
            ]
        ]);
    }

    /**
     * 保存新建的资源
     * @param Request $request
     * @return \think\Response
     */
    public function save(Request $request)
    {
        $data = $request->post();

        // 验证数据
        $validate = validate('ApprovalNode');
        if (!$validate->check($data)) {
            return json([
                'code' => 1,
                'message' => $validate->getError()
            ]);
        }

        // 创建节点
        $node = new ApprovalNode;
        $node->name = $data['name'];
        $node->process_id = $data['processId'];
        $node->type = $data['type'];
        $node->approver_type = $data['approverType'];
        $node->approval_type = $data['approvalType'] ?? 2; // 默认为或签
        $node->sort = $data['sort'] ?? 0;
        $node->status = $data['status'] ?? 1;

        // 根据审批人类型保存不同的数据
        switch ($data['approverType']) {
            case 1: // 指定人员
                $node->approver_ids = isset($data['approverIds']) ? implode(',', $data['approverIds']) : '';
                break;
            case 2: // 指定角色
                $node->role_ids = isset($data['roleIds']) ? implode(',', $data['roleIds']) : '';
                break;
            case 3: // 部门主管
                $node->department_ids = isset($data['departmentIds']) ? implode(',', $data['departmentIds']) : '';
                break;
        }

        $node->remark = $data['remark'] ?? '';

        if ($node->save()) {
            return json([
                'code' => 0,
                'message' => '创建成功',
                'data' => [
                    'id' => $node->id
                ]
            ]);
        } else {
            return json([
                'code' => 1,
                'message' => '创建失败'
            ]);
        }
    }

    /**
     * 保存更新的资源
     * @param Request $request
     * @param int $id
     * @return \think\Response
     */
    public function update(Request $request, $id)
    {
        $data = $request->put();

        // 验证数据
        $validate = validate('ApprovalNode');
        if (!$validate->check($data)) {
            return json([
                'code' => 1,
                'message' => $validate->getError()
            ]);
        }

        // 查询节点
        $node = ApprovalNode::find($id);
        if (!$node) {
            return json([
                'code' => 1,
                'message' => '节点不存在'
            ]);
        }

        // 更新数据
        $node->name = $data['name'];
        $node->type = $data['type'];
        $node->approver_type = $data['approverType'];
        $node->approval_type = $data['approvalType'] ?? 2; // 默认为会签
        $node->sort = $data['sort'] ?? 0;
        $node->status = $data['status'] ?? 1;

        // 根据审批人类型保存不同的数据
        switch ($data['approverType']) {
            case 1: // 指定人员
                $node->approver_ids = isset($data['approverIds']) ? implode(',', $data['approverIds']) : '';
                $node->role_ids = '';
                $node->department_ids = '';
                break;
            case 2: // 指定角色
                $node->approver_ids = '';
                $node->role_ids = isset($data['roleIds']) ? implode(',', $data['roleIds']) : '';
                $node->department_ids = '';
                break;
            case 3: // 部门主管
                $node->approver_ids = '';
                $node->role_ids = '';
                $node->department_ids = isset($data['departmentIds']) ? implode(',', $data['departmentIds']) : '';
                break;
        }

        $node->remark = $data['remark'] ?? '';

        if ($node->save()) {
            return json([
                'code' => 0,
                'message' => '更新成功'
            ]);
        } else {
            return json([
                'code' => 1,
                'message' => '更新失败'
            ]);
        }
    }

    /**
     * 删除审批节点
     * @param int $id
     * @return \think\Response
     */
    public function delete($id)
    {
        $node = ApprovalNode::where('id', $id)->find();

        if (!$node) {
            return json([
                'code' => 1,
                'message' => '节点不存在'
            ]);
        }

        // 检查是否有关联审批记录
        $hasRecord = \app\model\ApprovalRecord::where('node_id', $id)->find();
        if ($hasRecord) {
            return json([
                'code' => 1,
                'message' => '该节点已有审批记录，无法删除'
            ]);
        }

        // 检查是否有实例使用该节点作为当前节点
        $hasInstance = \app\model\ApprovalInstance::where('current_node', $id)->find();
        if ($hasInstance) {
            return json([
                'code' => 1,
                'message' => '该节点正在被使用，无法删除'
            ]);
        }

        // 删除节点
        $node->delete();

        return json([
            'code' => 0,
            'message' => '删除成功',
            'data' => [
                'deleted' => true
            ]
        ]);
    }
}
