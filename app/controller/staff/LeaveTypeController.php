<?php

declare(strict_types=1);

namespace app\controller\staff;

use app\BaseController;
use app\model\LeaveType;
use app\validate\LeaveTypeValidate;
use think\exception\ValidateException;
use think\facade\Request;
use think\facade\Db;
use think\Response;

/**
 * 请假类型管理控制器
 */
class LeaveTypeController extends BaseController
{
    /**
     * 获取请假类型列表
     *
     * @return Response
     */
    public function list()
    {
        // 获取请求参数
        $pageNum = Request::param('pageNum/d', 1);
        $pageSize = Request::param('pageSize/d', 10);
        $name = Request::param('name/s', '');
        $status = Request::param('status/d', null);

        // 构建查询
        $query = LeaveType::where('1=1');

        // 应用筛选条件
        if (!empty($name)) {
            $query->where('name', 'like', "%{$name}%");
        }
        if ($status !== null) {
            $query->where('status', $status);
        }

        // 执行分页查询
        $list = $query->order('id', 'desc')
            ->paginate([
                'list_rows' => $pageSize,
                'page' => $pageNum,
                'var_page' => 'pageNum',
            ])
            ->toArray();

        // 返回结果
        return $this->success([
            'list' => $list['data'],
            'total' => $list['total']
        ]);
    }

    /**
     * 获取请假类型详情
     *
     * @param int $id 请假类型ID
     * @return Response
     */
    public function read($id)
    {
        // 查询请假类型
        $leaveType = LeaveType::find($id);

        if (!$leaveType) {
            return $this->error('请假类型不存在', null, 404);
        }

        // 返回结果
        return $this->success($leaveType);
    }

    /**
     * 添加请假类型
     *
     * @return Response
     */
    public function save()
    {
        // 获取请求数据
        $data = $this->getInputData('post');

        // 验证数据
        try {
            validate(LeaveTypeValidate::class)
                ->scene('create')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 开始事务
        Db::startTrans();
        try {
            // 创建请假类型
            $leaveType = new LeaveType();
            $leaveType->save($data);

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success($leaveType, '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('添加失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新请假类型
     *
     * @return Response
     */
    public function update()
    {
        // 获取请求数据
        $data = $this->getInputData('put');

        // 验证数据
        try {
            validate(LeaveTypeValidate::class)
                ->scene('update')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查请假类型是否存在
        $leaveType = LeaveType::find($data['id']);
        if (!$leaveType) {
            return $this->error('请假类型不存在', null, 404);
        }

        // 检查编码是否已存在（如果更改了编码）
        if ($data['code'] !== $leaveType->code) {
            $existingCode = LeaveType::where('code', $data['code'])->find();
            if ($existingCode) {
                return $this->error('请假类型编码已存在');
            }
        }

        // 开始事务
        Db::startTrans();
        try {
            // 更新请假类型
            $leaveType->save($data);

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success($leaveType, '更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('更新失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 删除请假类型
     *
     * @param int $id 请假类型ID
     * @return Response
     */
    public function delete($id)
    {
        // 检查请假类型是否存在
        $leaveType = LeaveType::find($id);
        if (!$leaveType) {
            return $this->error('请假类型不存在', null, 404);
        }

        // TODO: 检查该请假类型是否已被使用
        // 如果已经有请假记录使用了此类型，应该禁止删除

        // 开始事务
        Db::startTrans();
        try {
            // 删除请假类型
            $leaveType->delete();

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(null, '删除成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('删除失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新请假类型状态
     *
     * @return Response
     */
    public function updateStatus()
    {
        // 获取请求数据
        $data = $this->getInputData('put');

        // 验证数据
        try {
            validate(LeaveTypeValidate::class)
                ->scene('status')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查请假类型是否存在
        $leaveType = LeaveType::find($data['id']);
        if (!$leaveType) {
            return $this->error('请假类型不存在', null, 404);
        }

        // 开始事务
        Db::startTrans();
        try {
            // 更新状态
            $leaveType->status = $data['status'];
            $leaveType->save();

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success($leaveType, '状态更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('状态更新失败: ' . $e->getMessage(), null, 500);
        }
    }
}
