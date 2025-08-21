<?php

namespace app\controller\approval;

use app\BaseController;
use app\model\ApprovalInstance;
use app\model\ApprovalNode;
use app\model\ApprovalRecord;
use app\model\ApprovalTemplate;
use app\model\LeaveApplication;
use app\model\LeaveType;
use think\facade\Db;
use think\Request;

class LeaveController extends BaseController
{
    /**
     * 创建请假申请
     * @param Request $request
     * @return \think\Response
     */
    public function save(Request $request)
    {
        // 从请求中获取当前登录用户ID
        $userId = $request->userInfo['uid'] ?? 0;

        $data = $request->post();

        // 验证数据
        if (empty($data['leaveType']) || !is_numeric($data['leaveType'])) {
            return json([
                'code' => 1,
                'message' => '请假类型不正确'
            ]);
        }

        // 验证请假类型是否存在和有效
        $leaveType = LeaveType::where([
            ['id', '=', $data['leaveType']],
            ['status', '=', 1]
        ])->find();

        if (!$leaveType) {
            return json([
                'code' => 1,
                'message' => '所选请假类型不存在或已禁用'
            ]);
        }

        // 判断是否为中层领导
        $isMiddleLeader = false;
        $user = \app\model\SysUser::find($userId);
        if ($user) {
            $isMiddleLeader = $user->isMiddleLeader();
        }

        // 检查最大请假天数限制
        if (!$isMiddleLeader && $leaveType->max_days > 0 && $data['days'] > $leaveType->max_days) {
            return json([
                'code' => 1,
                'message' => '超出该请假类型允许的最大天数(' . $leaveType->max_days . '天)'
            ]);
        }

        // 是否需要证明材料
        if ($leaveType->require_proof == 1 && empty($data['attachment'])) {
            return json([
                'code' => 1,
                'message' => '该请假类型需要上传证明材料'
            ]);
        }

        if (empty($data['startTime'])) {
            return json([
                'code' => 1,
                'message' => '开始时间不能为空'
            ]);
        }

        if (empty($data['endTime'])) {
            return json([
                'code' => 1,
                'message' => '结束时间不能为空'
            ]);
        }

        if (empty($data['days']) || $data['days'] <= 0) {
            return json([
                'code' => 1,
                'message' => '请假天数必须大于0'
            ]);
        }

        if (empty($data['reason'])) {
            return json([
                'code' => 1,
                'message' => '请假原因不能为空'
            ]);
        }

        // 获取请假模板
        $template = ApprovalTemplate::where([
            ['type', '=', 1], // 请假类型
            ['status', '=', 1]
        ])->find();

        if (!$template) {
            return json([
                'code' => 1,
                'message' => '请假模板不存在'
            ]);
        }

        // 组装表单数据
        $formData = [
            'leaveType' => $data['leaveType'],
            'leaveTypeName' => $leaveType->name,
            'startTime' => $data['startTime'],
            'endTime' => $data['endTime'],
            'days' => $data['days'],
            'reason' => $data['reason'],
            'contactInfo' => $data['contactInfo'] ?? '',
            'attachment' => $data['attachment'] ?? ''
        ];

        // 设置标题
        $title = ($isMiddleLeader ? '【中层领导】' : '') .
            '请假申请 - ' .
            $leaveType->name .
            ' ' . $data['days'] . '天';

        Db::startTrans();
        try {
            // 直接创建审批实例
            $instance = new ApprovalInstance;
            $instance->title = $title;
            $instance->template_id = $template->id;

            // 是否为中层领导，获取合适的流程
            $query = \app\model\ApprovalProcess::where([
                ['template_id', '=', $template->id],
                ['status', '=', 1]
            ]);

            if ($isMiddleLeader) {
                $query->where('is_for_leader', 1);

                // 检查是否有多个中层领导流程
                $leaderProcessCount = $query->count();

                if ($leaderProcessCount > 1) {
                    // 有多个中层领导流程，需要精确匹配
                    if ($data['days'] > 0) {
                        // 先尝试精确匹配天数范围的流程
                        $exactProcess = clone $query;
                        $exactProcess->where(function ($q) use ($data) {
                            $q->where('day_min', '<=', $data['days'])
                                ->where('day_max', '>=', $data['days']);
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
                            throw new \Exception('存在多个中层领导审批流程，但无法根据请假天数(' . $data['days'] . '天)匹配到合适的流程，请联系管理员配置');
                        }
                    } else {
                        // 没有指定天数，查找通用流程
                        $generalProcess = clone $query;
                        $generalProcess->whereNull('day_min')->whereNull('day_max');
                        $process = $generalProcess->order('id', 'desc')->find();

                        // 如果没有通用流程，返回错误提示
                        if (!$process) {
                            throw new \Exception('存在多个中层领导审批流程，但未指定请假天数，无法匹配合适的流程');
                        }
                    }
                } else if ($leaderProcessCount == 1) {
                    // 只有一个中层领导流程，直接使用
                    $process = $query->find();
                } else {
                    // 没有中层领导流程
                    throw new \Exception('未找到中层领导专用的审批流程，请联系管理员配置');
                }
            } else {
                $query->where('is_for_leader', 0);

                // 非中层领导需要根据天数匹配流程
                if ($data['days'] > 0) {
                    $query->where(function ($q) use ($data) {
                        $q->where(function ($q) use ($data) {
                            $q->where('day_min', '<=', $data['days'])
                                ->where('day_max', '>=', $data['days']);
                        })->whereOr(function ($q) {
                            $q->whereNull('day_min')
                                ->whereNull('day_max');
                        });
                    });
                }

                $process = $query->order('id', 'desc')->find();
            }

            if (!$process) {
                throw new \Exception('未找到合适的审批流程');
            }

            $instance->process_id = $process->id;
            $instance->apply_user_id = $userId;
            $instance->apply_time = date('Y-m-d H:i:s');
            $instance->form_data = $formData;

            // 查询流程的第一个节点
            $firstNode = \app\model\ApprovalNode::where([
                ['process_id', '=', $process->id],
                ['status', '=', 1]
            ])->order('sort', 'asc')->order('id', 'asc')->find();

            if (!$firstNode) {
                throw new \Exception('审批流程未配置节点');
            }

            $instance->current_node = $firstNode->id;
            $instance->status = 0; // 审批中
            $instance->save();

            // 获取审批人
            $approvers = $this->getNodeApprovers($firstNode);

            if (empty($approvers)) {
                throw new \Exception('未找到审批人');
            }

            // 创建审批记录
            foreach ($approvers as $approverId) {
                $record = new \app\model\ApprovalRecord;
                $record->instance_id = $instance->id;
                $record->node_id = $firstNode->id;
                $record->approver_id = $approverId;
                $record->action = 0; // 待审批
                $record->save();
            }

            // 创建请假记录
            $leave = new LeaveApplication;
            $leave->instance_id = $instance->id;
            $leave->user_id = $userId;
            $leave->leave_type = $data['leaveType'];
            $leave->start_time = $data['startTime'];
            $leave->end_time = $data['endTime'];
            $leave->days = $data['days'];
            $leave->reason = $data['reason'];
            $leave->contact_info = $data['contactInfo'] ?? '';
            $leave->attachment = $data['attachment'] ?? '';
            $leave->status = 0; // 审批中
            $leave->save();

            Db::commit();

            return json([
                'code' => 0,
                'message' => '申请成功',
                'data' => [
                    'id' => $leave->id,
                    'instanceId' => $instance->id
                ]
            ]);
        } catch (\Exception $e) {
            Db::rollback();
            return json([
                'code' => 1,
                'message' => '申请失败: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * 获取请假详情
     * @param int $id
     * @return \think\Response
     */
    public function read($id)
    {
        // 这里的ID是实例ID
        $instance = ApprovalInstance::where('id', $id)->find();

        if (!$instance) {
            return json([
                'code' => 1,
                'message' => '请假申请不存在'
            ]);
        }

        // 获取请假记录
        $leave = LeaveApplication::with(['user' => function ($query) {
            $query->field('id,realname');
        }])->where('instance_id', $id)->find();

        if (!$leave) {
            return json([
                'code' => 1,
                'message' => '请假记录不存在'
            ]);
        }

        // 获取请假类型
        $leaveType = LeaveType::where('id', $leave->leave_type)->find();

        $data = $leave->toArray();
        $data['userName'] = $data['user']['realname'] ?? '';
        $data['leaveTypeName'] = $leaveType ? $leaveType->name : '';
        $data['leaveType'] = $data['leave_type'] ?? '';
        unset($data['user']);
        $data['startTime'] = $data['start_time'] ?? '';
        $data['endTime'] = $data['end_time'] ?? '';
        $data['contactInfo'] = $data['contact_info'] ?? '';

        return json([
            'code' => 0,
            'message' => '获取成功',
            'data' => $data
        ]);
    }

    /**
     * 销假接口 - 将请假状态改为已完成，并恢复教职工考勤状态（管理员使用）
     * @param Request $request
     * @return \think\Response
     */
    public function cancel(Request $request)
    {
        // 获取请假ID
        $leaveId = $request->param('id', 0, 'intval');

        if (!$leaveId) {
            return json([
                'code' => 1,
                'message' => '参数错误，请提供请假ID'
            ]);
        }

        // 查询请假记录
        $leave = LeaveApplication::where('id', $leaveId)->find();
        if (!$leave) {
            return json([
                'code' => 1,
                'message' => '请假记录不存在'
            ]);
        }

        // 检查请假状态，只有已通过的请假才能销假
        if ($leave->status != 1) {
            return json([
                'code' => 1,
                'message' => '只有已审批通过的请假才能销假'
            ]);
        }

        // 添加销假备注字段
        $remark = $request->param('remark', '');

        Db::startTrans();
        try {
            // 更新请假状态为已销假
            $leave->status = 4; // 4-已销假
            $leave->cancel_remark = $remark; // 添加销假备注
            $leave->cancel_time = date('Y-m-d H:i:s'); // 添加销假时间
            $leave->cancel_by = $request->userInfo['uid'] ?? 0; // 添加销假人ID
            $leave->save();

            // 更新审批实例状态
            $instance = ApprovalInstance::where('id', $leave->instance_id)->find();
            if ($instance) {
                // 也将实例状态更新为已销假
                $instance->status = 4; // 4-已销假
                $instance->end_time = date('Y-m-d H:i:s');

                // 更新表单数据中的销假信息
                $formData = $instance->form_data;
                if (is_array($formData)) {
                    $formData['canceledAt'] = date('Y-m-d H:i:s');
                    $formData['isCanceled'] = true;
                    $formData['cancelRemark'] = $remark;
                    $formData['cancelBy'] = $request->userInfo['uid'] ?? 0;
                    $instance->form_data = $formData;
                }
                $instance->save();
            }

            // 通过身份证号关联更新教职工考勤状态
            // 查询请假人的用户信息
            $sysUser = \app\model\SysUser::where('id', $leave->user_id)->find();
            if ($sysUser && !empty($sysUser->id_card)) {
                // 直接通过身份证号找到对应的教职工档案
                $staffArchive = \app\model\StaffArchive::where('id_number', $sysUser->id_card)->find();

                // 如果找到对应的教职工档案，则更新考勤状态
                if ($staffArchive) {
                    // 恢复为正常状态
                    $staffArchive->attendance_status = 1; // 1-正常
                    $staffArchive->save();
                } else {
                    // 记录日志，未能找到对应的教职工档案
                    \think\facade\Log::warning('销假操作：未能找到对应的教职工档案，用户ID：' . $leave->user_id . '，身份证号：' . $sysUser->id_card);
                }
            } else {
                // 记录日志，未能找到对应的用户信息或身份证号
                \think\facade\Log::warning('销假操作：未能找到对应的用户信息或身份证号为空，用户ID：' . $leave->user_id);
            }

            Db::commit();
            return json([
                'code' => 0,
                'message' => '销假成功',
                'data' => [
                    'id' => $leave->id
                ]
            ]);
        } catch (\Exception $e) {
            Db::rollback();
            return json([
                'code' => 1,
                'message' => '销假失败: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * 批量销假接口 - 批量处理多个请假记录的销假操作（管理员使用）
     * @param Request $request
     * @return \think\Response
     */
    public function batchCancel(Request $request)
    {
        $leaveIds = $request->post('ids/a'); // 接收数组格式的请假ID列表
        $remark = $request->post('remark', ''); // 统一销假备注

        if (empty($leaveIds) || !is_array($leaveIds)) {
            return json([
                'code' => 1,
                'message' => '参数错误，请提供有效的请假ID列表'
            ]);
        }

        Db::startTrans();
        try {
            $currentTime = date('Y-m-d H:i:s');
            $currentUserId = $request->userInfo['uid'] ?? 0;
            $successCount = 0;
            $failedIds = [];
            $notFoundStaffCount = 0;

            // 查询所有指定ID的有效请假记录
            $leaveList = LeaveApplication::whereIn('id', $leaveIds)
                ->where('status', 1) // 只处理已通过状态的记录
                ->select();

            // 收集请假记录的用户ID和实例ID，用于批量更新
            $userIds = [];
            $instanceIds = [];
            foreach ($leaveList as $leave) {
                $userIds[] = $leave->user_id;
                $instanceIds[] = $leave->instance_id;
            }

            // 批量获取用户信息，减少数据库查询次数
            $userMap = [];
            if (!empty($userIds)) {
                $sysUsers = \app\model\SysUser::whereIn('id', $userIds)->select();
                foreach ($sysUsers as $user) {
                    $userMap[$user->id] = $user;
                }
            }

            // 提前查询所有相关的审批实例，减少循环中的查询
            $instanceMap = [];
            if (!empty($instanceIds)) {
                $instances = ApprovalInstance::whereIn('id', $instanceIds)->select();
                foreach ($instances as $instance) {
                    $instanceMap[$instance->id] = $instance;
                }
            }

            // 批量更新请假状态
            foreach ($leaveList as $leave) {
                try {
                    // 更新请假记录状态为已销假
                    $leave->status = 4; // 4-已销假
                    $leave->cancel_remark = $remark;
                    $leave->cancel_time = $currentTime;
                    $leave->cancel_by = $currentUserId;
                    $leave->save();

                    // 更新对应的审批实例
                    if (isset($instanceMap[$leave->instance_id])) {
                        $instance = $instanceMap[$leave->instance_id];
                        $instance->status = 4; // 4-已销假
                        $instance->end_time = $currentTime;

                        // 更新表单数据中的销假信息
                        $formData = $instance->form_data;
                        if (is_array($formData)) {
                            $formData['canceledAt'] = $currentTime;
                            $formData['isCanceled'] = true;
                            $formData['cancelRemark'] = $remark;
                            $formData['cancelBy'] = $currentUserId;
                            $instance->form_data = $formData;
                        }
                        $instance->save();
                    }

                    // 更新教职工考勤状态
                    $sysUser = $userMap[$leave->user_id] ?? null;
                    if ($sysUser && !empty($sysUser->id_card)) {
                        // 直接通过身份证号找到对应的教职工档案
                        $staffArchive = \app\model\StaffArchive::where('id_number', $sysUser->id_card)->find();

                        if ($staffArchive) {
                            $staffArchive->attendance_status = 1; // 1-正常
                            $staffArchive->save();
                        } else {
                            $notFoundStaffCount++;
                            \think\facade\Log::warning('批量销假：未找到匹配的教职工档案，用户ID：' . $leave->user_id . '，身份证号：' . $sysUser->id_card);
                        }
                    } else {
                        $notFoundStaffCount++;
                        \think\facade\Log::warning('批量销假：未找到用户信息或身份证号为空，用户ID：' . $leave->user_id);
                    }

                    $successCount++;
                } catch (\Exception $e) {
                    // 记录处理失败的ID，但不中断整个事务
                    $failedIds[] = $leave->id;
                    \think\facade\Log::error('批量销假处理异常：' . $e->getMessage() . '，请假ID：' . $leave->id);
                }
            }

            Db::commit();

            // 构建返回信息
            $message = "成功销假 {$successCount} 条记录";
            if ($notFoundStaffCount > 0) {
                $message .= "，其中 {$notFoundStaffCount} 条未找到对应教职工档案";
            }
            if (!empty($failedIds)) {
                $message .= "，失败 " . count($failedIds) . " 条记录";
            }

            return json([
                'code' => 0,
                'message' => $message,
                'data' => [
                    'successCount' => $successCount,
                    'notFoundStaffCount' => $notFoundStaffCount,
                    'failedIds' => $failedIds
                ]
            ]);
        } catch (\Exception $e) {
            Db::rollback();
            return json([
                'code' => 1,
                'message' => '批量销假失败: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * 获取待销假列表（管理员使用）
     * @param Request $request
     * @return \think\Response
     */
    public function pendingCancelList(Request $request)
    {
        $page = $request->param('page/d', 1);
        $limit = $request->param('pageSize/d', 10);
        $name = $request->param('staffName/s', ''); // 员工姓名
        $departmentId = $request->param('departmentId/d', null); // 部门ID
        $leaveType = $request->param('leaveType/d', null); // 请假类型
        $startDate = $request->param('startDate/s', ''); // 开始日期
        $endDate = $request->param('endDate/s', ''); // 结束日期

        // 优化查询：直接使用联表查询，只查已通过且未销假的记录
        $query = LeaveApplication::alias('l')
            ->join('sys_user u', 'l.user_id = u.id')
            ->leftJoin('leave_type t', 'l.leave_type = t.id')
            ->leftJoin('approval_instance i', 'l.instance_id = i.id')
            ->leftJoin('staff_archive s', 's.id_number = u.id_card') // 根据身份证号关联
            ->leftJoin('department d', 's.department_id = d.id')
            ->field([
                'l.id',
                'l.instance_id',
                'l.user_id',
                'l.leave_type',
                'l.start_time',
                'l.end_time',
                'l.days',
                'l.reason',
                'l.contact_info',
                'l.created_at',
                'u.realname as user_name',
                't.name as leave_type_name',
                'd.name as department_name',
                'i.title'
            ])
            ->where('l.status', 1); // 只查询已通过的记录

        // 应用筛选条件
        if (!empty($name)) {
            $query->where('u.realname', 'like', "%{$name}%");
        }
        if ($departmentId !== null) {
            $query->where('s.department_id', $departmentId);
        }
        if ($leaveType !== null) {
            $query->where('l.leave_type', $leaveType);
        }
        if (!empty($startDate)) {
            $query->where('l.start_time', '>=', $startDate);
        }
        if (!empty($endDate)) {
            $query->where('l.end_time', '<=', $endDate);
        }

        $count = $query->count();
        $list = $query->page($page, $limit)
            ->order('l.created_at', 'desc')
            ->select();

        $result = [];
        foreach ($list as $item) {
            $result[] = [
                'id' => $item['id'],
                'instanceId' => $item['instance_id'],
                'title' => $item['title'] ?? '',
                'userName' => $item['user_name'] ?? '',
                'departmentName' => $item['department_name'] ?? '',
                'userId' => $item['user_id'],
                'leaveType' => $item['leave_type'],
                'leaveTypeName' => $item['leave_type_name'] ?? '',
                'startTime' => $item['start_time'],
                'endTime' => $item['end_time'],
                'days' => $item['days'],
                'reason' => $item['reason'],
                'status' => 1,
                'statusText' => '已通过', // 固定为已通过
                'createdAt' => $item['created_at']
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
     * 获取请假列表（用于请假管理）
     * @param Request $request
     * @return \think\Response
     */
    public function list(Request $request)
    {
        $page = $request->param('page/d', 1);
        $limit = $request->param('limit/d', 10);
        $name = $request->param('name/s', ''); // 员工姓名
        $departmentId = $request->param('departmentId/d', null); // 部门ID
        $leaveType = $request->param('leaveType/d', null); // 请假类型
        $status = $request->param('status', null); // 请假状态
        $startDate = $request->param('startDate/s', ''); // 开始日期
        $endDate = $request->param('endDate/s', ''); // 结束日期

        // 优化查询：直接使用联表查询，减少嵌套查询
        $query = LeaveApplication::alias('l')
            ->join('sys_user u', 'l.user_id = u.id')
            ->leftJoin('leave_type t', 'l.leave_type = t.id')
            ->leftJoin('approval_instance i', 'l.instance_id = i.id')
            ->leftJoin('staff_archive s', 's.id_number = u.id_card') // 根据身份证号关联
            ->leftJoin('department d', 's.department_id = d.id')
            ->field([
                'l.id',
                'l.instance_id',
                'l.user_id',
                'l.leave_type',
                'l.start_time',
                'l.end_time',
                'l.days',
                'l.reason',
                'l.contact_info',
                'l.attachment',
                'l.status',
                'l.cancel_remark',
                'l.cancel_time',
                'l.cancel_by',
                'l.created_at',
                'u.realname as user_name',
                't.name as leave_type_name',
                'd.name as department_name',
                'i.title'
            ]);

        // 应用筛选条件
        if (!empty($name)) {
            $query->where('u.realname', 'like', "%{$name}%");
        }

        if ($departmentId !== null) {
            $query->where('s.department_id', $departmentId);
        }

        if ($leaveType !== null) {
            $query->where('l.leave_type', $leaveType);
        }

        if ($status !== null) {
            $query->where('l.status', $status);
        }

        if (!empty($startDate)) {
            $query->where('l.start_time', '>=', $startDate . ' 00:00:00');
        }

        if (!empty($endDate)) {
            $query->where('l.end_time', '<=', $endDate . ' 23:59:59');
        }

        // 统计总数
        $count = $query->count();

        // 获取列表数据，使用高效的分页方式
        $list = $query->page($page, $limit)
            ->order('l.created_at', 'desc')
            ->select();

        // 处理返回数据
        $result = [];
        foreach ($list as $item) {
            // 获取销假人信息，使用缓存优化
            $cancelUserName = '';
            if (!empty($item['cancel_by'])) {
                $cancelUser = \app\model\SysUser::where('id', $item['cancel_by'])->find();
                if ($cancelUser) {
                    $cancelUserName = $cancelUser->realname;
                }
            }

            $result[] = [
                'id' => $item['id'],
                'instanceId' => $item['instance_id'],
                'title' => $item['title'] ?? '请假申请',
                'userId' => $item['user_id'],
                'userName' => $item['user_name'] ?? '',
                'departmentName' => $item['department_name'] ?? '',
                'leaveType' => $item['leave_type'],
                'leaveTypeName' => $item['leave_type_name'] ?? '',
                'startTime' => $item['start_time'],
                'endTime' => $item['end_time'],
                'days' => $item['days'],
                'reason' => $item['reason'],
                'contactInfo' => $item['contact_info'] ?? '',
                'attachment' => $item['attachment'] ?? '',
                'status' => $item['status'],
                'statusText' => $this->getLeaveStatusText($item['status']),
                'cancelRemark' => $item['cancel_remark'] ?? '',
                'cancelTime' => $item['cancel_time'] ?? '',
                'cancelBy' => $item['cancel_by'] ?? 0,
                'cancelUserName' => $cancelUserName,
                'createdAt' => $item['created_at']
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
     * 获取请假状态文本
     * @param int $status
     * @return string
     */
    private function getLeaveStatusText($status)
    {
        $statusMap = [
            0 => '审批中',
            1 => '已通过',
            2 => '已驳回',
            3 => '已撤回',
            4 => '已销假'
        ];

        return isset($statusMap[$status]) ? $statusMap[$status] : '未知状态';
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
}
