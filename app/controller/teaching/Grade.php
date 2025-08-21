<?php

declare(strict_types=1);

namespace app\controller\teaching;

use app\BaseController;
use app\model\Grade as GradeModel;
use app\validate\Grade as GradeValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Request;

/**
 * 年级管理控制器
 */
class Grade extends BaseController
{
    /**
     * 年级验证器
     * @var GradeValidate
     */
    protected $validate;

    /**
     * 初始化
     */
    protected function initialize()
    {
        parent::initialize();
        $this->validate = new GradeValidate();
    }

    /**
     * 获取年级类型选项列表
     * 
     * @return \think\Response
     */
    public function options()
    {
        // 查询所有年级记录，获取id和type字段
        $types = GradeModel::field('id, name')
            ->distinct(true)
            ->where('status', 1) // 只获取启用状态的年级
            ->select();

        // 转换成前端下拉框需要的label-value格式
        $options = [];
        foreach ($types as $item) {
            $options[] = [
                'label' => $item['name'],
                'value' => $item['id']
            ];
        }

        return $this->success($options);
    }

    /**
     * 获取年级类型选项列表
     * 
     * @return \think\Response
     */
    public function type()
    {
        // 查询所有不重复的年级类型
        $types = GradeModel::field('type')
            ->distinct(true)
            ->where('status', 1) // 只获取启用状态的年级类型
            ->column('type');

        // 转换成前端下拉框需要的label-value格式
        $options = [];
        foreach ($types as $type) {
            $options[] = [
                'label' => $type,
                'value' => $type
            ];
        }

        return $this->success($options);
    }

    /**
     * 获取年级列表
     *
     * @return \think\Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('pageNum', 1, 'intval');
        $pageSize = Request::param('pageSize', 10, 'intval');
        $keywords = Request::param('keywords', '', 'trim');
        $type = Request::param('type', '', 'trim');
        $status = Request::param('status', '', 'intval');

        // 构建查询
        $query = GradeModel::order('id DESC');

        // 应用筛选条件
        if (!empty($keywords)) {
            $query = $query->where('name', 'like', "%{$keywords}%");
        }

        if (!empty($type)) {
            $query = $query->where('type', $type);
        }

        if ($status !== '') {
            $query = $query->where('status', $status);
        }

        // 获取总记录数
        $total = $query->count();

        // 获取分页数据
        $list = $query->page($page, $pageSize)
            ->select()
            ->each(function ($item) {
                $item['status_text'] = $item->status_text;
                return $item;
            })
            ->toArray();

        // 返回结果
        return $this->success([
            'list' => $list,
            'total' => $total
        ]);
    }

    /**
     * 获取年级详情
     *
     * @param int $id 年级ID
     * @return \think\Response
     */
    public function read($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询年级详情
        $grade = GradeModel::find($id);

        if (!$grade) {
            return $this->error('年级不存在', null, 404);
        }

        // 添加状态文本
        $grade['status_text'] = $grade->status_text;

        // 返回结果
        return $this->success($grade);
    }

    /**
     * 新增年级
     *
     * @return \think\Response
     */
    public function save()
    {
        // 获取请求参数并自动转换字段名
        $data = $this->getInputData('post');

        try {
            // 验证数据
            $this->validate->scene('save')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 开启事务
        Db::startTrans();
        try {
            // 创建年级
            $grade = new GradeModel();
            $grade->save($data);

            // 提交事务
            Db::commit();

            return $this->success(['id' => $grade->id], '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('添加失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新年级
     *
     * @return \think\Response
     */
    public function update()
    {
        // 获取请求参数并自动转换字段名
        $data = $this->getInputData('put');

        try {
            // 验证数据
            $this->validate->scene('update')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询年级是否存在
        $grade = GradeModel::find($data['id']);
        if (!$grade) {
            return $this->error('年级不存在', null, 404);
        }

        // 如果名称变更，检查是否存在重名
        if ($data['name'] != $grade->name) {
            $exists = GradeModel::where('name', $data['name'])->where('id', '<>', $data['id'])->find();
            if ($exists) {
                return $this->error('年级名称已存在', null, 400);
            }
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新年级
            $grade->save($data);

            // 提交事务
            Db::commit();

            return $this->success(['success' => true], '更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('更新失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新指定年级的状态
     *
     * @param int $id 年级ID
     * @return \think\Response
     */
    public function updateStatusById($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 获取请求参数
        $data = $this->getInputData('put');

        if (!isset($data['status']) || !in_array($data['status'], [0, 1])) {
            return $this->error('状态参数错误');
        }

        // 查询年级是否存在
        $grade = GradeModel::find($id);
        if (!$grade) {
            return $this->error('年级不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新年级状态
            $grade->status = $data['status'];
            $grade->save();

            // 提交事务
            Db::commit();

            return $this->success(['success' => true], '状态更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('状态更新失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 删除年级
     *
     * @param int $id 年级ID
     * @return \think\Response
     */
    public function delete($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询年级是否存在
        $grade = GradeModel::find($id);
        if (!$grade) {
            return $this->error('年级不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 删除年级
            $grade->delete();

            // 提交事务
            Db::commit();

            return $this->success(['success' => true], '删除成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('删除失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新年级状态
     *
     * @return \think\Response
     */
    public function updateStatus()
    {
        // 获取请求参数并自动转换字段名
        $data = $this->getInputData('put');

        try {
            // 验证数据
            $this->validate->scene('updateStatus')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询年级是否存在
        $grade = GradeModel::find($data['id']);
        if (!$grade) {
            return $this->error('年级不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新年级状态
            $grade->status = $data['status'];
            $grade->save();

            // 提交事务
            Db::commit();

            return $this->success(['success' => true], '状态更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('状态更新失败：' . $e->getMessage(), null, 500);
        }
    }
}
