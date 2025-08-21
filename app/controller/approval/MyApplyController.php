<?php

namespace app\controller\approval;

use app\BaseController;
use app\model\ApprovalInstance;
use app\model\ApprovalRecord;
use think\facade\Db;
use think\Request;

class MyApplyController extends BaseController
{
    /**
     * 获取我的申请列表
     * @param Request $request
     * @return \think\Response
     */
    public function list(Request $request)
    {
        // 从请求中获取当前登录用户ID
        $userId = $request->userInfo['uid'] ?? 0;

        $page = $request->param('page/d', 1);
        $limit = $request->param('limit/d', 10);
        $status = $request->param('status');

        $query = ApprovalInstance::where('apply_user_id', $userId);

        if (is_numeric($status)) {
            $query->where('status', $status);
        }

        $count = $query->count();

        $list = $query->with(['template', 'currentNodeInfo'])
            ->page($page, $limit)
            ->order('apply_time', 'desc')
            ->select()
            ->toArray();

        $result = [];
        foreach ($list as $item) {
            $result[] = [
                'id' => $item['id'],
                'title' => $item['title'],
                'templateId' => $item['template_id'],
                'templateName' => $item['template']['name'] ?? '',
                'applyTime' => $item['apply_time'],
                'currentNode' => $item['current_node'],
                'currentNodeName' => $item['current_node'] ? ($item['currentNodeInfo']['name'] ?? '') : '',
                'status' => $item['status'],
                'statusText' => $this->getStatusText($item['status']),
                'endTime' => $item['status'] == 0 ? null : ($item['end_time'] ?? null),
                'formData' => $item['form_data'] ?? []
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
     * 撤回申请
     * @param int $id
     * @param Request $request
     * @return \think\Response
     */
    public function revoke($id, Request $request)
    {
        // 从请求中获取当前登录用户ID
        $userId = $request->userInfo['uid'] ?? 0;

        $instance = ApprovalInstance::where([
            ['id', '=', $id],
            ['apply_user_id', '=', $userId],
            ['status', '=', 0] // 审批中状态
        ])->find();

        if (!$instance) {
            return json([
                'code' => 1,
                'message' => '申请不存在或已结束，无法撤回'
            ]);
        }

        Db::startTrans();
        try {
            // 更新实例状态为已撤回
            $instance->status = 3; // 3-已撤回
            $instance->end_time = date('Y-m-d H:i:s');
            $result = $instance->save();

            if (!$result) {
                throw new \Exception('撤回失败');
            }

            // 更新所有相关的审批记录状态为已撤回
            ApprovalRecord::where([
                ['instance_id', '=', $id],
                ['action', '=', 0] // 只更新待审批状态的记录
            ])->update(['action' => 3]); // 3-已撤回

            // 更新关联的业务单据状态
            switch ($instance->template_id) {
                case 1: // 请假审批
                    $leave = \app\model\LeaveApplication::where('instance_id', $id)->find();
                    if ($leave) {
                        $leave->status = 3; // 3-已撤回
                        $leave->save();

                        // 查询当前用户的用户信息
                        $sysUser = \app\model\SysUser::where('id', $leave->user_id)->find();
                        if ($sysUser) {
                            // 通过姓名和身份证号匹配教职工档案
                            $staffArchive = \app\model\StaffArchive::where([
                                ['name', '=', $sysUser->realname],
                                ['id_number', '=', $sysUser->id_card]
                            ])->find();

                            // 如果找到对应的教职工，并且当前考勤状态是请假，则恢复为正常
                            if ($staffArchive && $staffArchive->attendance_status == 4) {
                                $staffArchive->attendance_status = 1; // 1-正常
                                $staffArchive->save();
                            }
                        }
                    }
                    break;

                // 其他类型的审批单据处理...

                default:
                    break;
            }

            Db::commit();
            return json([
                'code' => 0,
                'message' => '撤回成功'
            ]);
        } catch (\Exception $e) {
            Db::rollback();
            return json([
                'code' => 1,
                'message' => '撤回失败: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * 获取状态文本
     * @param int $status
     * @return string
     */
    private function getStatusText($status)
    {
        $statusMap = [
            0 => '审批中',
            1 => '已通过',
            2 => '已拒绝',
            3 => '已撤回'
        ];

        return $statusMap[$status] ?? '未知状态';
    }
}
