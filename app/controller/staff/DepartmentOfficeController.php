<?php

declare(strict_types=1);

namespace app\controller\staff;

use app\BaseController;
use app\model\DepartmentOffice;
use app\validate\DepartmentOfficeValidate;
use think\exception\ValidateException;
use think\facade\Request;
use think\facade\Db;
use think\Response;

/**
 * 部门科室控制器
 */
class DepartmentOfficeController extends BaseController
{
    /**
     * 获取科室列表
     *
     * @return Response
     */
    public function list()
    {
        // 获取请求参数
        $pageNum = Request::param('pageNum/d', 1);
        $pageSize = Request::param('pageSize/d', 10);
        $keywords = Request::param('keywords/s', '');
        $status = Request::param('status/d', null);
        $departmentId = Request::param('departmentId/d', null);

        // 构建查询
        $query = DepartmentOffice::alias('o')
            ->leftJoin('department d', 'o.department_id = d.id')
            ->field('o.*, d.name as department_name');

        // 应用筛选条件
        if (!empty($keywords)) {
            $query->where('o.name|o.manager_name', 'like', "%{$keywords}%");
        }
        if ($status !== null) {
            $query->where('o.status', $status);
        }
        if ($departmentId !== null) {
            $query->where('o.department_id', $departmentId);
        }

        // 执行分页查询
        $list = $query->order('o.id', 'desc')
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
     * 获取科室详情
     *
     * @param int $id 科室ID
     * @return Response
     */
    public function read($id)
    {
        // 查询科室
        $office = DepartmentOffice::alias('o')
            ->leftJoin('department d', 'o.department_id = d.id')
            ->field('o.*, d.name as department_name')
            ->where('o.id', $id)
            ->find();

        if (!$office) {
            return $this->error('科室不存在', null, 404);
        }

        // 返回结果
        return $this->success($office);
    }

    /**
     * 添加科室
     *
     * @return Response
     */
    public function save()
    {
        // 获取请求数据
        $data = $this->getInputData('post');

        // 验证数据
        try {
            validate(DepartmentOfficeValidate::class)
                ->scene('create')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 开始事务
        Db::startTrans();
        try {
            // 创建科室
            $office = new DepartmentOffice();
            $office->save($data);

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success($office, '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('添加失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新科室
     *
     * @return Response
     */
    public function update()
    {
        // 获取请求数据
        $data = $this->getInputData('put');

        // 验证数据
        try {
            validate(DepartmentOfficeValidate::class)
                ->scene('update')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查科室是否存在
        $office = DepartmentOffice::find($data['id']);
        if (!$office) {
            return $this->error('科室不存在', null, 404);
        }

        // 开始事务
        Db::startTrans();
        try {
            // 更新科室
            $office->save($data);

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success($office, '更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('更新失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 删除科室
     *
     * @param int $id 科室ID
     * @return Response
     */
    public function delete($id)
    {
        // 检查科室是否存在
        $office = DepartmentOffice::find($id);
        if (!$office) {
            return $this->error('科室不存在', null, 404);
        }

        // 检查是否有人员
        $staffCount = \app\model\DepartmentStaff::where('office_id', $id)->count();
        if ($staffCount > 0) {
            return $this->error('该科室下有人员，无法删除');
        }

        // 开始事务
        Db::startTrans();
        try {
            // 删除科室
            $office->delete();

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
     * 更新科室状态
     *
     * @return Response
     */
    public function updateStatus()
    {
        // 获取请求数据
        $data = $this->getInputData('put');

        // 验证数据
        try {
            validate(DepartmentOfficeValidate::class)
                ->scene('status')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查科室是否存在
        $office = DepartmentOffice::find($data['id']);
        if (!$office) {
            return $this->error('科室不存在', null, 404);
        }

        // 开始事务
        Db::startTrans();
        try {
            // 更新状态
            $office->status = $data['status'];
            $office->save();

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success($office, '状态更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('状态更新失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 获取指定部门的科室列表
     *
     * @param int $departmentId 部门ID
     * @return Response
     */
    public function getByDepartment($departmentId)
    {
        // 检查部门是否存在
        $department = \app\model\Department::find($departmentId);
        if (!$department) {
            return $this->error('部门不存在', null, 404);
        }

        // 查询科室列表
        $offices = DepartmentOffice::where('department_id', $departmentId)
            ->where('status', 1)
            ->order('id', 'asc')
            ->select();

        // 返回结果
        return $this->success($offices);
    }
}
