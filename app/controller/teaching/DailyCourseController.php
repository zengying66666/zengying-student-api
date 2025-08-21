<?php

declare(strict_types=1);

namespace app\controller\teaching;

use app\BaseController;
use app\model\DailyCourse;
use app\model\Schedule;
use app\validate\DailyCourse as DailyCourseValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Request;

/**
 * 日课程管理控制器
 */
class DailyCourseController extends BaseController
{
    /**
     * 日课程验证器
     * @var DailyCourseValidate
     */
    protected $validate;

    /**
     * 初始化
     */
    protected function initialize()
    {
        parent::initialize();
        $this->validate = new DailyCourseValidate();
    }

    /**
     * 获取日课程列表
     *
     * @return \think\Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('pageNum', 1, 'intval');
        $pageSize = Request::param('pageSize', 10, 'intval');
        $keywords = Request::param('keywords', '', 'trim');
        $status = Request::param('status', '', 'intval');

        // 构建查询
        $query = DailyCourse::order('sort ASC, id ASC');

        // 应用筛选条件
        if (!empty($keywords)) {
            $query = $query->where('name', 'like', "%{$keywords}%");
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
     * 获取日课程详情
     *
     * @param int $id 日课程ID
     * @return \think\Response
     */
    public function read($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询日课程详情
        $dailyCourse = DailyCourse::find($id);
        if (!$dailyCourse) {
            return $this->error('日课程不存在', null, 404);
        }

        // 添加文本显示
        $dailyCourse['status_text'] = $dailyCourse->status_text;

        // 返回结果
        return $this->success($dailyCourse);
    }

    /**
     * 新增日课程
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

        // 检查日课程名称是否已存在
        $exists = DailyCourse::where('name', $data['name'])->find();
        if ($exists) {
            return $this->error('日课程名称已存在');
        }

        // 开启事务
        Db::startTrans();
        try {
            // 创建日课程
            $dailyCourse = new DailyCourse();
            // 默认状态为启用
            if (!isset($data['status'])) {
                $data['status'] = DailyCourse::STATUS_ENABLED;
            }
            // 默认排序为0
            if (!isset($data['sort'])) {
                $data['sort'] = 0;
            }
            $dailyCourse->save($data);

            // 提交事务
            Db::commit();

            return $this->success(['id' => $dailyCourse->id], '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('添加失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新日课程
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

        // 查询日课程是否存在
        $dailyCourse = DailyCourse::find($data['id']);
        if (!$dailyCourse) {
            return $this->error('日课程不存在', null, 404);
        }

        // 如果日课程名称变更，检查是否与其他日课程冲突
        if ($data['name'] != $dailyCourse->name) {
            $exists = DailyCourse::where('name', $data['name'])->where('id', '<>', $data['id'])->find();
            if ($exists) {
                return $this->error('日课程名称已存在', null, 400);
            }
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新日课程
            $dailyCourse->save($data);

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
     * 删除日课程
     *
     * @param int $id 日课程ID
     * @return \think\Response
     */
    public function delete($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询日课程是否存在
        $dailyCourse = DailyCourse::find($id);
        if (!$dailyCourse) {
            return $this->error('日课程不存在', null, 404);
        }

        // 检查是否有关联的课程表项
        $scheduleCount = Schedule::where('daily_course_id', $id)->count();
        if ($scheduleCount > 0) {
            return $this->error('该日课程已被课程表使用，不能删除');
        }

        // 开启事务
        Db::startTrans();
        try {
            // 删除日课程
            $dailyCourse->delete();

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
     * 更新日课程状态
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

        // 查询日课程是否存在
        $dailyCourse = DailyCourse::find($data['id']);
        if (!$dailyCourse) {
            return $this->error('日课程不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新日课程状态
            $dailyCourse->status = $data['status'];
            $dailyCourse->save();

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
     * 根据ID更新日课程状态
     *
     * @param int $id 日课程ID
     * @return \think\Response
     */
    public function updateStatusById($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 获取状态参数
        $status = Request::put('status');
        if (!in_array($status, [DailyCourse::STATUS_ENABLED, DailyCourse::STATUS_DISABLED])) {
            return $this->error('状态参数无效');
        }

        // 查询日课程是否存在
        $dailyCourse = DailyCourse::find($id);
        if (!$dailyCourse) {
            return $this->error('日课程不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新日课程状态
            $dailyCourse->status = $status;
            $dailyCourse->save();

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
     * 获取所有可用的日课程（不分页）
     * 
     * @return \think\Response
     */
    public function options()
    {
        // 获取所有启用的日课程
        $list = DailyCourse::where('status', DailyCourse::STATUS_ENABLED)
            ->order('sort ASC, id ASC')
            ->select()
            ->toArray();

        // 返回结果
        return $this->success($list);
    }
}
