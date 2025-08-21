<?php

declare(strict_types=1);

namespace app\controller\staff;

use app\BaseController;
use app\model\Department;
use app\validate\DepartmentValidate;
use think\exception\ValidateException;
use think\facade\Request;
use think\facade\Db;
use think\Response;

/**
 * 部门管理控制器
 */
class DepartmentController extends BaseController
{
    /**
     * 获取部门列表
     *
     * @return Response
     */
    public function list()
    {
        // 获取请求参数
        $pageNum = Request::param('pageNum/d', 1);
        $pageSize = Request::param('pageSize/d', 100000);
        $keywords = Request::param('keywords/s', '');
        $status = Request::param('status/d', null);

        // 构建查询
        $query = Department::alias('d')
            ->leftJoin('department p', 'd.parent_id = p.id')
            ->field('d.*, p.name as parent_name');

        // 应用筛选条件
        if (!empty($keywords)) {
            $query->where('d.name|d.manager_name', 'like', "%{$keywords}%");
        }
        if ($status !== null) {
            $query->where('d.status', $status);
        }

        // 执行分页查询
        $list = $query->order('d.id', 'desc')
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
     * 获取部门树形数据
     *
     * @return Response
     */
    public function tree()
    {
        // 获取所有启用状态的部门
        $departments = Department::where('status', 1)->order('id', 'asc')->select()->toArray();

        // 构建部门树
        $tree = $this->buildDepartmentTree($departments);

        // 返回结果
        return $this->success($tree);
    }

    /**
     * 构建部门树
     *
     * @param array $departments 部门数组
     * @param int|null $parentId 父部门ID
     * @return array
     */
    private function buildDepartmentTree(array $departments, $parentId = null)
    {
        $tree = [];
        foreach ($departments as $department) {
            if ($department['parent_id'] == $parentId) {
                $children = $this->buildDepartmentTree($departments, $department['id']);
                if (!empty($children)) {
                    $department['children'] = $children;
                }
                $tree[] = $department;
            }
        }
        return $tree;
    }

    /**
     * 获取部门详情
     *
     * @param int $id 部门ID
     * @return Response
     */
    public function read($id)
    {
        // 查询部门
        $department = Department::alias('d')
            ->leftJoin('department p', 'd.parent_id = p.id')
            ->field('d.*, p.name as parent_name')
            ->where('d.id', $id)
            ->find();

        if (!$department) {
            return $this->error('部门不存在', null, 404);
        }

        // 返回结果
        return $this->success($department);
    }

    /**
     * 添加部门
     *
     * @return Response
     */
    public function save()
    {
        // 获取请求数据
        $data = $this->getInputData('post');

        // 验证数据
        try {
            validate(DepartmentValidate::class)
                ->scene('create')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 开始事务
        Db::startTrans();
        try {
            // 创建部门
            $department = new Department();
            $department->save($data);

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success($department, '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('添加失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新部门
     *
     * @return Response
     */
    public function update()
    {
        // 获取请求数据
        $data = $this->getInputData('put');

        // 验证数据
        try {
            validate(DepartmentValidate::class)
                ->scene('update')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查部门是否存在
        $department = Department::find($data['id']);
        if (!$department) {
            return $this->error('部门不存在', null, 404);
        }

        // 检查是否将部门的上级部门设置为自己或自己的子部门
        if (!empty($data['parent_id'])) {
            if ($data['parent_id'] == $data['id']) {
                return $this->error('上级部门不能是自己');
            }

            // 检查是否是子部门
            $childDepartments = $this->getChildDepartmentIds($data['id']);
            if (in_array($data['parent_id'], $childDepartments)) {
                return $this->error('上级部门不能是自己的子部门');
            }
        }

        // 开始事务
        Db::startTrans();
        try {
            // 更新部门
            $department->save($data);

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success($department, '更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('更新失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 删除部门
     *
     * @param int $id 部门ID
     * @return Response
     */
    public function delete($id)
    {
        // 检查部门是否存在
        $department = Department::find($id);
        if (!$department) {
            return $this->error('部门不存在', null, 404);
        }

        // 检查是否有子部门
        $childCount = Department::where('parent_id', $id)->count();
        if ($childCount > 0) {
            return $this->error('该部门下有子部门，无法删除');
        }

        // 检查是否有科室
        $officeCount = \app\model\DepartmentOffice::where('department_id', $id)->count();
        if ($officeCount > 0) {
            return $this->error('该部门下有科室，无法删除');
        }

        // 检查是否有人员
        $staffCount = \app\model\DepartmentStaff::where('department_id', $id)->count();
        if ($staffCount > 0) {
            return $this->error('该部门下有人员，无法删除');
        }

        // 检查是否有教师
        $teacherCount = \app\model\TeacherArchive::where('department_id', $id)->count();
        if ($teacherCount > 0) {
            return $this->error('该部门下有教师，无法删除');
        }

        // 开始事务
        Db::startTrans();
        try {
            // 删除部门
            $department->delete();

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
     * 更新部门状态
     *
     * @return Response
     */
    public function updateStatus()
    {
        // 获取请求数据
        $data = $this->getInputData('put');

        // 验证数据
        try {
            validate(DepartmentValidate::class)
                ->scene('status')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查部门是否存在
        $department = Department::find($data['id']);
        if (!$department) {
            return $this->error('部门不存在', null, 404);
        }

        // 开始事务
        Db::startTrans();
        try {
            // 更新状态
            $department->status = $data['status'];
            $department->save();

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success($department, '状态更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('状态更新失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 获取指定部门下的所有子部门ID
     *
     * @param int $departmentId 部门ID
     * @return array
     */
    private function getChildDepartmentIds($departmentId)
    {
        $childIds = [];
        $children = Department::where('parent_id', $departmentId)->select();

        foreach ($children as $child) {
            $childIds[] = $child->id;
            $childIds = array_merge($childIds, $this->getChildDepartmentIds($child->id));
        }

        return $childIds;
    }
}
