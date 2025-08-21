<?php

namespace app\controller\approval;

use app\BaseController;
use app\model\ApprovalTemplate;
use think\facade\Db;
use think\Request;

class TemplateController extends BaseController
{
    /**
     * 获取审批模板列表
     * @param Request $request
     * @return \think\Response
     */
    public function list(Request $request)
    {
        $page = $request->param('page', 1, 'intval');
        $pageSize = $request->param('pageSize', 10, 'intval');
        $name = $request->param('name', '');
        $type = $request->param('type', '', 'intval');
        $status = $request->param('status', '', 'intval');

        $query = ApprovalTemplate::where('1=1');

        if (!empty($name)) {
            $query->where('name', 'like', "%{$name}%");
        }

        if ($type !== '') {
            $query->where('type', $type);
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        $total = $query->count();
        $list = $query->page($page, $pageSize)
            ->order('id', 'desc')
            ->select()
            ->append(['type_text', 'status_text'])
            ->toArray();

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
     * 获取审批模板详情
     * @param int $id
     * @return \think\Response
     */
    public function read($id)
    {
        $template = ApprovalTemplate::where('id', $id)->find();

        if (!$template) {
            return json([
                'code' => 1,
                'message' => '模板不存在'
            ]);
        }

        return json([
            'code' => 0,
            'message' => '获取成功',
            'data' => $template
        ]);
    }

    /**
     * 添加审批模板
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
                'message' => '模板名称不能为空'
            ]);
        }

        if (empty($data['code'])) {
            return json([
                'code' => 1,
                'message' => '模板编码不能为空'
            ]);
        }

        if (!isset($data['type']) || !in_array($data['type'], [1, 2, 3])) {
            return json([
                'code' => 1,
                'message' => '模板类型不正确'
            ]);
        }

        // 检查编码是否已存在
        $exists = ApprovalTemplate::where('code', $data['code'])->find();
        if ($exists) {
            return json([
                'code' => 1,
                'message' => '模板编码已存在'
            ]);
        }

        if (empty($data['formItems'])) {
            $data['formItems'] = '[]';  // 使用空数组作为默认值
        }

        // 创建模板
        $template = new ApprovalTemplate;
        $template->name = $data['name'];
        $template->code = $data['code'];
        $template->type = $data['type'];
        $template->form_items = $data['formItems'] ?? [];
        $template->status = $data['status'] ?? 1;
        $template->remark = $data['remark'] ?? '';
        $template->save();

        return json([
            'code' => 0,
            'message' => '创建成功',
            'data' => [
                'id' => $template->id
            ]
        ]);
    }

    /**
     * 更新审批模板
     * @param Request $request
     * @param int $id
     * @return \think\Response
     */
    public function update(Request $request, $id)
    {
        $template = ApprovalTemplate::where('id', $id)->find();

        if (!$template) {
            return json([
                'code' => 1,
                'message' => '模板不存在'
            ]);
        }

        $data = $request->put();

        // 如果更新编码，检查是否已存在
        if (isset($data['code']) && $data['code'] != $template->code) {
            $exists = ApprovalTemplate::where('code', $data['code'])->where('id', '<>', $id)->find();
            if ($exists) {
                return json([
                    'code' => 1,
                    'message' => '模板编码已存在'
                ]);
            }
        }

        // 更新字段
        if (isset($data['name'])) {
            $template->name = $data['name'];
        }

        if (isset($data['code'])) {
            $template->code = $data['code'];
        }

        if (isset($data['type'])) {
            $template->type = $data['type'];
        }

        if (isset($data['formItems'])) {
            $template->form_items = $data['formItems'];
        }

        if (isset($data['status'])) {
            $template->status = $data['status'];
        }

        if (isset($data['remark'])) {
            $template->remark = $data['remark'];
        }

        $template->save();

        return json([
            'code' => 0,
            'message' => '更新成功',
            'data' => [
                'updated' => true
            ]
        ]);
    }

    /**
     * 删除审批模板
     * @param int $id
     * @return \think\Response
     */
    public function delete($id)
    {
        $template = ApprovalTemplate::where('id', $id)->find();

        if (!$template) {
            return json([
                'code' => 1,
                'message' => '模板不存在'
            ]);
        }

        // 检查是否有关联流程
        $hasProcess = \app\model\ApprovalProcess::where('template_id', $id)->find();
        if ($hasProcess) {
            return json([
                'code' => 1,
                'message' => '该模板已关联流程，无法删除'
            ]);
        }

        // 删除模板
        $template->delete();

        return json([
            'code' => 0,
            'message' => '删除成功',
            'data' => [
                'deleted' => true
            ]
        ]);
    }
}
