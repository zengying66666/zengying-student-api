<?php

namespace app\controller\approval;

use app\BaseController;
use app\model\ApprovalProcess;
use app\model\ApprovalTemplate;
use think\Request;

class ProcessController extends BaseController
{
    /**
     * 获取审批流程列表
     * @param Request $request
     * @return \think\Response
     */
    public function list(Request $request)
    {
        $page = $request->param('page', 1, 'intval');
        $pageSize = $request->param('pageSize', 10, 'intval');
        $templateId = $request->param('templateId', '', 'intval');
        $name = $request->param('name', '');
        $status = $request->param('status', '', 'intval');

        $query = ApprovalProcess::where('1=1');

        if (!empty($name)) {
            $query->where('name', 'like', "%{$name}%");
        }

        if ($templateId !== '') {
            $query->where('template_id', $templateId);
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        $total = $query->count();
        $list = $query->with(['template' => function ($query) {
            $query->field('id,name');
        }])
            ->page($page, $pageSize)
            ->order('id', 'desc')
            ->select()
            ->append(['status_text', 'is_for_leader_text'])
            ->toArray();

        // 处理返回结果
        foreach ($list as &$item) {
            $item['templateName'] = $item['template']['name'] ?? '';
            unset($item['template']);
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
     * 获取审批流程详情
     * @param int $id
     * @return \think\Response
     */
    public function read($id)
    {
        $process = ApprovalProcess::with(['template' => function ($query) {
            $query->field('id,name');
        }])->where('id', $id)->find();

        if (!$process) {
            return json([
                'code' => 1,
                'message' => '流程不存在'
            ]);
        }

        $data = $process->toArray();
        $data['templateName'] = $data['template']['name'] ?? '';
        unset($data['template']);

        return json([
            'code' => 0,
            'message' => '获取成功',
            'data' => $data
        ]);
    }

    /**
     * 添加审批流程
     * @param Request $request
     * @return \think\Response
     */
    public function save(Request $request)
    {
        $data = $request->post();

        // 验证数据
        if (empty($data['name'])) {
            return json([
                'code' => 1,
                'message' => '流程名称不能为空'
            ]);
        }

        if (empty($data['templateId'])) {
            return json([
                'code' => 1,
                'message' => '模板ID不能为空'
            ]);
        }

        // 检查模板是否存在
        $template = ApprovalTemplate::where('id', $data['templateId'])->find();
        if (!$template) {
            return json([
                'code' => 1,
                'message' => '关联模板不存在'
            ]);
        }

        // 创建流程
        $process = new ApprovalProcess;
        $process->name = $data['name'];
        $process->template_id = $data['templateId'];
        $process->is_for_leader = $data['isForLeader'] ?? 0;
        $process->day_min = $data['dayMin'] ?? null;
        $process->day_max = $data['dayMax'] ?? null;
        $process->status = $data['status'] ?? 1;
        $process->remark = $data['remark'] ?? '';
        $process->save();

        return json([
            'code' => 0,
            'message' => '创建成功',
            'data' => [
                'id' => $process->id
            ]
        ]);
    }

    /**
     * 更新审批流程
     * @param Request $request
     * @param int $id
     * @return \think\Response
     */
    public function update(Request $request, $id)
    {
        $process = ApprovalProcess::where('id', $id)->find();

        if (!$process) {
            return json([
                'code' => 1,
                'message' => '流程不存在'
            ]);
        }

        $data = $request->put();

        // 如果更新模板ID，检查模板是否存在
        if (isset($data['templateId']) && $data['templateId'] != $process->template_id) {
            $template = ApprovalTemplate::where('id', $data['templateId'])->find();
            if (!$template) {
                return json([
                    'code' => 1,
                    'message' => '关联模板不存在'
                ]);
            }
            $process->template_id = $data['templateId'];
        }

        // 更新字段
        if (isset($data['name'])) {
            $process->name = $data['name'];
        }

        if (isset($data['isForLeader'])) {
            $process->is_for_leader = $data['isForLeader'];
        }

        if (isset($data['dayMin'])) {
            $process->day_min = $data['dayMin'];
        }

        if (isset($data['dayMax'])) {
            $process->day_max = $data['dayMax'];
        }

        if (isset($data['status'])) {
            $process->status = $data['status'];
        }

        if (isset($data['remark'])) {
            $process->remark = $data['remark'];
        }

        $process->save();

        return json([
            'code' => 0,
            'message' => '更新成功',
            'data' => [
                'updated' => true
            ]
        ]);
    }

    /**
     * 删除审批流程
     * @param int $id
     * @return \think\Response
     */
    public function delete($id)
    {
        $process = ApprovalProcess::where('id', $id)->find();

        if (!$process) {
            return json([
                'code' => 1,
                'message' => '流程不存在'
            ]);
        }

        // 检查是否有关联节点
        $hasNode = \app\model\ApprovalNode::where('process_id', $id)->find();
        if ($hasNode) {
            return json([
                'code' => 1,
                'message' => '该流程已关联节点，请先删除节点'
            ]);
        }

        // 检查是否有关联实例
        $hasInstance = \app\model\ApprovalInstance::where('process_id', $id)->find();
        if ($hasInstance) {
            return json([
                'code' => 1,
                'message' => '该流程已被使用，无法删除'
            ]);
        }

        // 删除流程
        $process->delete();

        return json([
            'code' => 0,
            'message' => '删除成功',
            'data' => [
                'deleted' => true
            ]
        ]);
    }
}
