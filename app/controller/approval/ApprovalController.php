<?php

namespace app\controller\approval;

use app\BaseController;
use app\model\ApprovalInstance;
use app\model\ApprovalNode;
use app\model\ApprovalRecord;
use think\facade\Db;
use think\Request;

class ApprovalController extends BaseController
{
    /**
     * 获取待我审批列表
     * @param Request $request
     * @return \think\Response
     */
    public function pending(Request $request)
    {
        // 从请求中获取当前登录用户ID
        $userId = $request->userInfo['uid'] ?? 0;

        $page = $request->param('page/d', 1);
        $limit = $request->param('limit/d', 10);

        $query = ApprovalRecord::with(['instance', 'node'])
            ->where([
                ['approver_id', '=', $userId],
                ['action', '=', 0] // 待审批
            ]);

        $count = $query->count();

        $list = $query->page($page, $limit)
            ->order('id', 'desc')
            ->select()
            ->append(['action_text']) // 使用模型获取器
            ->toArray();

        $result = [];
        foreach ($list as $item) {
            $result[] = [
                'id' => $item['id'],
                'instanceId' => $item['instance_id'],
                'title' => $item['instance']['title'] ?? '',
                'applyUserId' => $item['instance']['apply_user_id'] ?? 0,
                'applyUserName' => $this->getUserName($item['instance']['apply_user_id'] ?? 0),
                'applyTime' => $item['instance']['apply_time'] ?? '',
                'nodeName' => $item['node']['name'] ?? '',
                'status' => $item['action'],
                'statusText' => $item['action_text'] ?? '',  // 使用模型获取器
                'nodeId' => $item['node_id']
            ];
        }

        return json([
            'code' => 0,
            'message' => '获取成功',
            'data' => [
                'list' => $result,
                'total' => $count,
                'page' => $page,
                'limit' => $limit
            ]
        ]);
    }

    /**
     * 获取我已审批列表
     * @param Request $request
     * @return \think\Response
     */
    public function approved(Request $request)
    {
        // 从请求中获取当前登录用户ID
        $userId = $request->userInfo['uid'] ?? 0;

        $page = $request->param('page/d', 1);
        $limit = $request->param('limit/d', 10);

        $query = ApprovalRecord::with(['instance', 'node'])
            ->where([
                ['approver_id', '=', $userId],
                ['action', '>', 0] // 已审批(同意或拒绝)
            ]);

        $count = $query->count();

        $list = $query->page($page, $limit)
            ->order('id', 'desc')
            ->select()
            ->append(['action_text']) // 使用模型获取器
            ->toArray();

        $result = [];
        foreach ($list as $item) {
            $result[] = [
                'id' => $item['id'],
                'instanceId' => $item['instance_id'],
                'title' => $item['instance']['title'] ?? '',
                'applyUserId' => $item['instance']['apply_user_id'] ?? 0,
                'applyUserName' => $this->getUserName($item['instance']['apply_user_id'] ?? 0),
                'applyTime' => $item['instance']['apply_time'] ?? '',
                'nodeName' => $item['node']['name'] ?? '',
                'status' => $item['action'],
                'statusText' => $item['action_text'] ?? '',  // 使用模型获取器
                'approveTime' => $item['approval_time'],
                'remark' => $item['comment']
            ];
        }

        return json([
            'code' => 0,
            'message' => '获取成功',
            'data' => [
                'list' => $result,
                'total' => $count,
                'page' => $page,
                'limit' => $limit
            ]
        ]);
    }

    /**
     * 提交审批
     * @param Request $request
     * @return \think\Response
     */
    public function approve(Request $request)
    {
        // 从请求中获取当前登录用户ID
        $userId = $request->userInfo['uid'] ?? 0;

        $data = $request->post();

        if (empty($data['recordId']) || !is_numeric($data['recordId'])) {
            return json([
                'code' => 1,
                'message' => '参数错误'
            ]);
        }

        if (empty($data['action']) || !in_array($data['action'], [1, 2])) {
            return json([
                'code' => 1,
                'message' => '审批操作类型错误'
            ]);
        }

        // 查询审批记录
        $record = ApprovalRecord::where([
            ['id', '=', $data['recordId']],
            ['approver_id', '=', $userId],
            ['action', '=', 0] // 待审批状态
        ])->find();

        if (!$record) {
            return json([
                'code' => 1,
                'message' => '审批记录不存在或已处理'
            ]);
        }

        // 查询审批实例
        $instance = ApprovalInstance::where('id', $record->instance_id)->find();
        if (!$instance) {
            return json([
                'code' => 1,
                'message' => '审批实例不存在'
            ]);
        }

        if ($instance->status != 0) {
            return json([
                'code' => 1,
                'message' => '该审批已结束，无法进行操作'
            ]);
        }

        Db::startTrans();
        try {
            // 更新审批记录
            $record->action = $data['action']; // 1-同意，2-拒绝
            $record->approval_time = date('Y-m-d H:i:s');
            $record->comment = $data['remark'] ?? '';
            $record->save();

            // 如果是拒绝，直接结束审批
            if ($data['action'] == 2) {
                $this->endApproval($instance, 2); // 2-拒绝

                Db::commit();
                return json([
                    'code' => 0,
                    'message' => '已拒绝该申请'
                ]);
            }

            // 获取当前节点信息
            $currentNode = \app\model\ApprovalNode::where('id', $instance->current_node)->find();
            if (!$currentNode) {
                throw new \Exception('当前节点不存在');
            }

            // 判断节点审批类型：1-会签(默认，所有人都要同意)，2-或签(一人同意即可)
            $approvalType = $currentNode->approval_type ?? 1;

            // 如果是或签类型，一人同意即可进入下一节点
            if ($approvalType == 2) {
                // 将该节点其他待审批记录标记为"自动通过"
                ApprovalRecord::where([
                    ['instance_id', '=', $instance->id],
                    ['node_id', '=', $record->node_id],
                    ['action', '=', 0], // 待审批
                    ['id', '<>', $record->id] // 不包括当前记录
                ])->update([
                    'action' => 3, // 3-自动通过
                    'approval_time' => date('Y-m-d H:i:s'),
                    'comment' => '其他审批人已审批通过，系统自动通过'
                ]);

                // 直接进入下一节点
                $nextNode = $this->getNextNode($currentNode);

                if (!$nextNode) {
                    // 没有下一个节点，审批结束
                    $this->endApproval($instance, 1); // 1-通过

                    Db::commit();
                    return json([
                        'code' => 0,
                        'message' => '审批已通过，流程已结束'
                    ]);
                }

                // 更新当前节点
                $instance->current_node = $nextNode->id;
                $instance->save();

                // 获取下一个节点的审批人
                $approvers = $this->getNodeApprovers($nextNode);

                if (empty($approvers)) {
                    throw new \Exception('未找到下一节点的审批人');
                }

                // 创建下一个节点的审批记录
                foreach ($approvers as $approverId) {
                    $newRecord = new ApprovalRecord;
                    $newRecord->instance_id = $instance->id;
                    $newRecord->node_id = $nextNode->id;
                    $newRecord->approver_id = $approverId;
                    $newRecord->action = 0; // 待审批
                    $newRecord->save();
                }

                Db::commit();
                return json([
                    'code' => 0,
                    'message' => '审批成功，已进入下一个审批节点'
                ]);
            }

            // 如果是会签类型，检查同一节点是否还有其他待审批记录
            $pendingCount = ApprovalRecord::where([
                ['instance_id', '=', $instance->id],
                ['node_id', '=', $record->node_id],
                ['action', '=', 0] // 待审批
            ])->count();

            if ($pendingCount > 0) {
                // 还有其他审批人未审批，等待他们审批
                Db::commit();
                return json([
                    'code' => 0,
                    'message' => '审批成功，等待其他审批人审批'
                ]);
            }

            // 所有人都已审批，进入下一节点
            $nextNode = $this->getNextNode($currentNode);

            if (!$nextNode) {
                // 没有下一个节点，审批结束
                $this->endApproval($instance, 1); // 1-通过

                Db::commit();
                return json([
                    'code' => 0,
                    'message' => '审批已通过，流程已结束'
                ]);
            }

            // 更新当前节点
            $instance->current_node = $nextNode->id;
            $instance->save();

            // 获取下一个节点的审批人
            $approvers = $this->getNodeApprovers($nextNode);

            if (empty($approvers)) {
                throw new \Exception('未找到下一节点的审批人');
            }

            // 创建下一个节点的审批记录
            foreach ($approvers as $approverId) {
                $newRecord = new ApprovalRecord;
                $newRecord->instance_id = $instance->id;
                $newRecord->node_id = $nextNode->id;
                $newRecord->approver_id = $approverId;
                $newRecord->action = 0; // 待审批
                $newRecord->save();
            }

            Db::commit();
            return json([
                'code' => 0,
                'message' => '审批成功，已进入下一个审批节点'
            ]);
        } catch (\Exception $e) {
            Db::rollback();
            return json([
                'code' => 1,
                'message' => '审批操作失败: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * 获取用户名
     * @param int $userId
     * @return string
     */
    private function getUserName($userId)
    {
        $user = \app\model\SysUser::where('id', $userId)->find();
        return $user ? $user->realname : '';
    }

    /**
     * 结束审批流程
     * @param ApprovalInstance $instance
     * @param int $status 1-通过，2-拒绝
     * @return bool
     */
    private function endApproval(ApprovalInstance $instance, $status)
    {
        // 更新实例状态
        $instance->status = $status;
        $instance->end_time = date('Y-m-d H:i:s');
        $instance->save();

        // 更新关联的业务单据状态
        $leave = \app\model\LeaveApplication::where('instance_id', $instance->id)->find();
        if ($leave) {
            $leave->status = $status; // 1-已通过，2-已拒绝
            $leave->save();

            // 如果请假审批通过，更新教职工考勤状态为请假
            if ($status == 1) {
                // 查询请假人的用户信息
                $sysUser = \app\model\SysUser::where('id', $leave->user_id)->find();
                if ($sysUser) {
                    // 通过姓名和身份证号匹配教职工档案
                    $staffArchive = \app\model\StaffArchive::where([
                        ['name', '=', $sysUser->realname],
                        ['id_number', '=', $sysUser->id_card]
                    ])->find();

                    if ($staffArchive) {
                        $staffArchive->attendance_status = 4; // 4-请假
                        $staffArchive->save();
                    } else {
                        // 记录日志，未找到对应的教职工档案
                        \think\facade\Log::warning('请假审批通过：未找到对应的教职工档案，用户ID：' . $leave->user_id . '，姓名：' . $sysUser->realname);
                    }
                } else {
                    // 记录日志，未找到对应的用户信息
                    \think\facade\Log::warning('请假审批通过：未找到对应的用户信息，用户ID：' . $leave->user_id);
                }
            }
        }

        return true;
    }

    /**
     * 获取节点审批人
     * @param \app\model\ApprovalNode $node
     * @return array
     */
    private function getNodeApprovers(\app\model\ApprovalNode $node)
    {
        $approvers = [];

        switch ($node->approver_type) {
            case 1: // 指定人员
                if (!empty($node->approver_ids)) {
                    $approvers = explode(',', $node->approver_ids);
                }
                break;

            case 2: // 指定角色
                if (!empty($node->role_ids)) {
                    $roleIds = explode(',', $node->role_ids);
                    // 查询具有这些角色的用户
                    $userRoles = \app\model\SysUserRole::whereIn('role_id', $roleIds)->select();
                    foreach ($userRoles as $userRole) {
                        $approvers[] = $userRole->user_id;
                    }
                    $approvers = array_unique($approvers);
                }
                break;

            case 3: // 部门主管
                if (!empty($node->department_ids)) {
                    // 查询部门负责人
                    $departmentIds = explode(',', $node->department_ids);
                    $departments = Db::name('department')
                        ->whereIn('id', $departmentIds)
                        ->whereNotNull('manager_name')
                        ->select();

                    foreach ($departments as $dept) {
                        // 查找与部门经理名称匹配的用户
                        $manager = \app\model\SysUser::where('realname', $dept['manager_name'])->find();
                        if ($manager) {
                            $approvers[] = $manager->id;
                        }
                    }
                    $approvers = array_unique($approvers);
                }
                break;
        }

        return $approvers;
    }

    /**
     * 获取下一个节点
     * @param \app\model\ApprovalNode $currentNode
     * @return \app\model\ApprovalNode|null
     */
    private function getNextNode(\app\model\ApprovalNode $currentNode)
    {
        return \app\model\ApprovalNode::where([
            ['process_id', '=', $currentNode->process_id],
            ['sort', '>', $currentNode->sort],
            ['status', '=', 1]
        ])->order('sort', 'asc')->order('id', 'asc')->find();
    }
}
