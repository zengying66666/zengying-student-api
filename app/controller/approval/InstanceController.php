<?php

namespace app\controller\approval;

use app\BaseController;
use app\model\ApprovalInstance;
use app\model\ApprovalNode;
use app\model\ApprovalProcess;
use app\model\ApprovalRecord;
use app\model\ApprovalTemplate;
use think\facade\Db;
use think\Request;

class InstanceController extends BaseController
{
    /**
     * 获取审批实例列表
     * @param Request $request
     * @return \think\Response
     */
    public function list(Request $request)
    {
        $page = $request->param('page', 1, 'intval');
        $pageSize = $request->param('pageSize', 10, 'intval');
        $templateId = $request->param('templateId', '', 'intval');
        $status = $request->param('status', '', 'intval');
        $staffName = $request->param('staffName', '');
        $startDate = $request->param('startDate', '');
        $endDate = $request->param('endDate', '');
        $departmentId = $request->param('departmentId', '', 'intval');

        $query = ApprovalInstance::where('1=1');

        if ($templateId !== '') {
            $query->where('template_id', $templateId);
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($departmentId !== '') {
            $query->whereExists(function ($query) use ($departmentId) {
                $query->table('sys_user')
                    ->whereColumn('sys_user.id', 'approval_instance.apply_user_id')
                    ->where('sys_user.department_id', $departmentId);
            });
        }

        if (!empty($startDate)) {
            $query->where('apply_time', '>=', $startDate . ' 00:00:00');
        }

        if (!empty($endDate)) {
            $query->where('apply_time', '<=', $endDate . ' 23:59:59');
        }

        if (!empty($staffName)) {
            $query->whereExists(function ($query) use ($staffName) {
                $query->table('sys_user')
                    ->whereColumn('sys_user.id', 'approval_instance.apply_user_id')
                    ->where('sys_user.realname', 'like', "%{$staffName}%");
            });
        }

        $total = $query->count();
        $list = $query->with([
            'template' => function ($query) {
                $query->field('id,name');
            },
            'process' => function ($query) {
                $query->field('id,name');
            },
            'applyUser' => function ($query) {
                $query->field('id,realname');
            },
            'currentNodeInfo' => function ($query) {
                $query->field('id,name');
            }
        ])
            ->page($page, $pageSize)
            ->order('id', 'desc')
            ->select()
            ->append(['status_text'])
            ->toArray();

        // 处理返回结果
        foreach ($list as &$item) {
            $item['templateName'] = $item['template']['name'] ?? '';
            $item['processName'] = $item['process']['name'] ?? '';
            $item['applyUserName'] = $item['apply_user']['realname'] ?? '';
            $item['currentNodeName'] = $item['current_node_info']['name'] ?? '';

            unset($item['template']);
            unset($item['process']);
            unset($item['apply_user']);
            unset($item['current_node_info']);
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
     * 获取审批实例详情
     * @param int $id
     * @return \think\Response
     */
    public function read($id)
    {
        // 查询审批实例及相关信息，添加获取器结果
        $instance = ApprovalInstance::with([
            'template',
            'process' => function ($query) {
                $query->with(['nodes' => function ($q) {
                    $q->where('status', 1)->order('sort', 'asc');
                }]);
            },
            'applyUser' => function ($query) {
                $query->field('id,realname');
            },
            'currentNodeInfo',
            'records' => function ($query) {
                $query->with(['approver', 'node']);
            }
        ])
            ->where('id', $id)
            ->append(['status_text']) // 使用模型获取器
            ->find();

        if (!$instance) {
            return json([
                'code' => 1,
                'message' => '审批实例不存在'
            ]);
        }

        $data = $instance->toArray();

        // 处理审批流程，将所有节点信息整合到records字段中
        $records = [];

        // 首先收集所有节点信息并建立映射
        $nodeMap = [];
        if (!empty($data['process']['nodes'])) {
            foreach ($data['process']['nodes'] as $node) {
                // 构建节点信息，直接使用模型的获取器结果
                $nodeMap[$node['id']] = [
                    'id' => $node['id'],
                    'nodeId' => $node['id'],
                    'nodeName' => $node['name'],
                    'processId' => $node['process_id'],
                    'type' => $node['type'],
                    'typeText' => $node['type_text'] ?? '',  // 使用模型获取器
                    'approverType' => $node['approver_type'],
                    'approverTypeText' => $node['approver_type_text'] ?? '',  // 使用模型获取器
                    'sort' => $node['sort'],
                    'approverId' => null,
                    'approverName' => null,
                    'action' => null,
                    'actionText' => null,
                    'comment' => null,
                    'approvalTime' => null,
                    'createdAt' => null,
                    'status' => 'future' // 默认为未到达节点
                ];
            }
        }

        // 然后用审批记录填充节点
        if (!empty($data['records'])) {
            foreach ($data['records'] as $record) {
                $nodeId = $record['node_id'];

                if (isset($nodeMap[$nodeId])) {
                    // 更新节点信息
                    $nodeMap[$nodeId]['approverId'] = $record['approver_id'];
                    $nodeMap[$nodeId]['approverName'] = $record['approver']['realname'] ?? '';
                    $nodeMap[$nodeId]['action'] = $record['action'];
                    $nodeMap[$nodeId]['actionText'] = $record['action_text'] ?? '';  // 使用模型获取器
                    $nodeMap[$nodeId]['comment'] = $record['comment'];
                    $nodeMap[$nodeId]['approvalTime'] = $record['approval_time'];
                    $nodeMap[$nodeId]['createdAt'] = $record['created_at'];

                    // 根据记录状态更新节点状态
                    if ($record['action'] == 0) {
                        $nodeMap[$nodeId]['status'] = 'current'; // 当前节点
                    } else {
                        $nodeMap[$nodeId]['status'] = 'past'; // 已处理节点
                    }
                }
            }
        }

        // 根据排序合并所有节点信息
        foreach ($nodeMap as $nodeInfo) {
            $records[] = $nodeInfo;
        }

        // 按节点排序顺序排序
        usort($records, function ($a, $b) {
            return $a['sort'] - $b['sort'];
        });

        // 构建返回结果
        $result = [
            'id' => $data['id'],
            'title' => $data['title'],
            'templateId' => $data['template_id'],
            'templateName' => $data['template']['name'] ?? '',
            'templateType' => $data['template']['type'] ?? 0,
            'processId' => $data['process_id'],
            'processName' => $data['process']['name'] ?? '',
            'applyUserId' => $data['apply_user_id'],
            'applyUserName' => $data['applyUser']['realname'] ?? '',
            'applyTime' => $data['apply_time'],
            'formData' => $data['form_data'] ?? [],
            'currentNode' => $data['current_node'],
            'currentNodeName' => $data['currentNodeInfo']['name'] ?? '',
            'status' => $data['status'],
            'statusText' => $data['status_text'] ?? '',  // 使用模型获取器
            'remark' => $data['remark'],
            // 'endTime' => $data['end_time'],
            'records' => $records
        ];

        return json([
            'code' => 0,
            'message' => '获取成功',
            'data' => $result
        ]);
    }

    /**
     * 创建审批实例
     * @param Request $request
     * @return \think\Response
     */
    public function save(Request $request)
    {
        $data = $request->post();

        // 验证数据
        if (empty($data['templateId'])) {
            return json([
                'code' => 1,
                'message' => '模板ID不能为空'
            ]);
        }

        if (empty($data['title'])) {
            return json([
                'code' => 1,
                'message' => '标题不能为空'
            ]);
        }

        // 检查模板是否存在
        $template = ApprovalTemplate::where('id', $data['templateId'])->find();
        if (!$template) {
            return json([
                'code' => 1,
                'message' => '模板不存在'
            ]);
        }

        // 获取当前登录用户
        $userId = $request->userInfo['uid'] ?? 0; // 这里应该从登录用户获取，示例中默认为0

        // 判断是否为中层领导
        $isMiddleLeader = false;
        $user = \app\model\SysUser::find($userId);
        if ($user) {
            $isMiddleLeader = $user->isMiddleLeader();
        }

        // 根据条件获取合适的流程
        $process = null;

        if ($template->type == 1) { // 请假流程
            $days = isset($data['formData']) && isset($data['formData']['days']) ? floatval($data['formData']['days']) : 0;

            // 查询适合的请假流程
            $query = ApprovalProcess::where([
                ['template_id', '=', $data['templateId']],
                ['status', '=', 1]
            ]);

            if ($isMiddleLeader) {
                $query->where('is_for_leader', 1);

                // 检查是否有多个中层领导流程
                $leaderProcessCount = $query->count();

                if ($leaderProcessCount > 1) {
                    // 有多个中层领导流程，需要精确匹配
                    if ($days > 0) {
                        // 先尝试精确匹配天数范围的流程
                        $exactProcess = clone $query;
                        $exactProcess->where(function ($q) use ($days) {
                            $q->where('day_min', '<=', $days)
                                ->where('day_max', '>=', $days);
                        });
                        $process = $exactProcess->order('id', 'desc')->find();

                        // 如果没有精确匹配的，再查找没有设置天数范围的通用流程
                        if (!$process) {
                            $generalProcess = clone $query;
                            $generalProcess->where(function ($q) {
                                $q->whereNull('day_min')
                                    ->whereNull('day_max');
                            });
                            $process = $generalProcess->order('id', 'desc')->find();
                        }

                        // 如果还是没找到，则返回错误提示
                        if (!$process) {
                            return json([
                                'code' => 1,
                                'message' => '存在多个中层领导审批流程，但无法根据请假天数(' . $days . '天)匹配到合适的流程，请联系管理员配置'
                            ]);
                        }
                    } else {
                        // 没有指定天数，查找通用流程
                        $generalProcess = clone $query;
                        $generalProcess->whereNull('day_min')->whereNull('day_max');
                        $process = $generalProcess->order('id', 'desc')->find();

                        // 如果没有通用流程，返回错误提示
                        if (!$process) {
                            return json([
                                'code' => 1,
                                'message' => '存在多个中层领导审批流程，但未指定请假天数，无法匹配合适的流程'
                            ]);
                        }
                    }
                } else if ($leaderProcessCount == 1) {
                    // 只有一个中层领导流程，直接使用
                    $process = $query->find();
                } else {
                    // 没有中层领导流程
                    return json([
                        'code' => 1,
                        'message' => '未找到中层领导专用的审批流程，请联系管理员配置'
                    ]);
                }
            } else {
                $query->where('is_for_leader', 0);

                // 非中层领导需要根据天数匹配流程
                if ($days > 0) {
                    $query->where(function ($q) use ($days) {
                        $q->where(function ($q) use ($days) {
                            $q->where('day_min', '<=', $days)
                                ->where('day_max', '>=', $days);
                        })->whereOr(function ($q) {
                            $q->whereNull('day_min')
                                ->whereNull('day_max');
                        });
                    });
                }

                $process = $query->order('id', 'desc')->find();
            }
        } else {
            // 其他流程类型，直接根据模板ID查询
            $process = ApprovalProcess::where([
                ['template_id', '=', $data['templateId']],
                ['status', '=', 1]
            ])->order('id', 'desc')->find();
        }

        if (!$process) {
            return json([
                'code' => 1,
                'message' => '未找到合适的审批流程'
            ]);
        }

        // 查询流程的第一个节点
        $firstNode = ApprovalNode::where([
            ['process_id', '=', $process->id],
            ['status', '=', 1]
        ])->order('sort', 'asc')->order('id', 'asc')->find();

        if (!$firstNode) {
            return json([
                'code' => 1,
                'message' => '审批流程未配置节点'
            ]);
        }

        // 获取审批人
        $approvers = $this->getNodeApprovers($firstNode);
        if (empty($approvers)) {
            return json([
                'code' => 1,
                'message' => '未找到审批人'
            ]);
        }

        Db::startTrans();
        try {
            // 创建审批实例
            $instance = new ApprovalInstance;
            $instance->title = $data['title'];
            $instance->template_id = $data['templateId'];
            $instance->process_id = $process->id;
            $instance->apply_user_id = $userId;
            $instance->apply_time = date('Y-m-d H:i:s');
            $instance->form_data = $data['formData'] ?? null;
            $instance->current_node = $firstNode->id;
            $instance->status = 0; // 审批中
            $instance->save();

            // 创建审批记录
            foreach ($approvers as $approverId) {
                $record = new ApprovalRecord;
                $record->instance_id = $instance->id;
                $record->node_id = $firstNode->id;
                $record->approver_id = $approverId;
                $record->action = 0; // 待审批
                $record->save();
            }

            // 如果是请假模板，创建请假记录
            if ($template->type == 1 && isset($data['formData'])) {
                $formData = $data['formData'];

                // 验证请假表单数据
                if (empty($formData['leaveType']) || !is_numeric($formData['leaveType'])) {
                    throw new \Exception('请假类型不正确');
                }

                if (empty($formData['startTime'])) {
                    throw new \Exception('开始时间不能为空');
                }

                if (empty($formData['endTime'])) {
                    throw new \Exception('结束时间不能为空');
                }

                if (empty($formData['days']) || $formData['days'] <= 0) {
                    throw new \Exception('请假天数必须大于0');
                }

                if (empty($formData['reason'])) {
                    throw new \Exception('请假原因不能为空');
                }

                // 创建请假记录
                $leave = new \app\model\LeaveApplication;
                $leave->instance_id = $instance->id;
                $leave->user_id = $userId;
                $leave->leave_type = $formData['leaveType'];
                $leave->start_time = $formData['startTime'];
                $leave->end_time = $formData['endTime'];
                $leave->days = $formData['days'];
                $leave->reason = $formData['reason'];
                $leave->contact_info = $formData['contactInfo'] ?? '';
                $leave->attachment = $formData['attachment'] ?? '';
                $leave->status = 0; // 审批中
                $leave->save();
            }

            Db::commit();

            return json([
                'code' => 0,
                'message' => '创建成功',
                'data' => [
                    'id' => $instance->id,
                    'processId' => $process->id
                ]
            ]);
        } catch (\Exception $e) {
            Db::rollback();
            return json([
                'code' => 1,
                'message' => '创建失败: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * 获取节点审批人
     * @param ApprovalNode $node
     * @return array
     */
    private function getNodeApprovers(ApprovalNode $node)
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
                    // 这里需要根据实际情况查询部门主管
                    // 示例中简化处理
                    $departmentIds = explode(',', $node->department_ids);
                    // 假设每个部门的主管ID等于部门ID
                    $approvers = $departmentIds;
                }
                break;
        }

        return $approvers;
    }
}
