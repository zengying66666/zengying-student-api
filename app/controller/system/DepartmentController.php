<?php

declare(strict_types=1);

namespace app\controller\system;

use app\BaseController;
use app\model\SysDepartment;
use app\model\SysUser;
use app\validate\DepartmentValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\Request;

/**
 * 部门管理控制器
 */
class DepartmentController extends BaseController
{
    /**
     * 获取部门列表
     *
     * @param Request $request
     * @return \think\Response
     */
    public function list(Request $request)
    {
        // 获取查询参数
        $name = $request->param('name', '');
        $status = $request->param('status', '');

        // 构建查询条件
        $where = [];
        if (!empty($name)) {
            $where[] = ['name', 'like', "%{$name}%"];
        }
        if ($status !== '') {
            $where[] = ['status', '=', $status];
        }

        // 查询部门列表
        $list = SysDepartment::where($where)
            ->order('order_num', 'asc')
            ->order('id', 'asc')
            ->select();

        // 将部门列表构建成树形结构
        $tree = $this->buildDepartmentTree($list->toArray());

        return json([
            'code' => 200,
            'message' => 'success',
            'data' => $tree,
            'request_id' => uniqid()
        ]);
    }

    /**
     * 获取部门详情
     *
     * @param Request $request
     * @param int $id
     * @return \think\Response
     */
    public function read(Request $request, $id)
    {
        $department = SysDepartment::find($id);
        if (!$department) {
            return json([
                'code' => 404,
                'message' => '部门不存在',
                'data' => null,
                'request_id' => uniqid()
            ])->code(404);
        }

        return json([
            'code' => 200,
            'message' => 'success',
            'data' => $department,
            'request_id' => uniqid()
        ]);
    }

    /**
     * 新增部门
     *
     * @param Request $request
     * @return \think\Response
     */
    public function save(Request $request)
    {
        // 获取请求参数
        $data = $request->post();

        // 验证数据
        try {
            validate(DepartmentValidate::class)->scene('create')->check($data);
        } catch (ValidateException $e) {
            return json([
                'code' => 400,
                'message' => $e->getMessage(),
                'data' => null,
                'request_id' => uniqid()
            ])->code(400);
        }

        // 验证父部门
        if (isset($data['parent_id']) && $data['parent_id'] > 0) {
            $parentDept = SysDepartment::find($data['parent_id']);
            if (!$parentDept) {
                return json([
                    'code' => 400,
                    'message' => '父部门不存在',
                    'data' => null,
                    'request_id' => uniqid()
                ])->code(400);
            }
        }

        // 创建部门
        $department = new SysDepartment();
        $department->save([
            'parent_id' => $data['parent_id'] ?? 0,
            'name' => $data['name'],
            'order_num' => $data['order_num'] ?? 0,
            'status' => $data['status'] ?? 1,
        ]);

        return json([
            'code' => 200,
            'message' => '部门创建成功',
            'data' => ['id' => $department->id],
            'request_id' => uniqid()
        ]);
    }

    /**
     * 更新部门
     *
     * @param Request $request
     * @return \think\Response
     */
    public function update(Request $request)
    {
        // 获取请求参数
        $data = $request->put();

        // 验证参数
        if (empty($data['id'])) {
            return json([
                'code' => 400,
                'message' => '部门ID不能为空',
                'data' => null,
                'request_id' => uniqid()
            ])->code(400);
        }

        // 检查部门是否存在
        $department = SysDepartment::find($data['id']);
        if (!$department) {
            return json([
                'code' => 404,
                'message' => '部门不存在',
                'data' => null,
                'request_id' => uniqid()
            ])->code(404);
        }

        // 验证数据
        try {
            validate(DepartmentValidate::class)->scene('update')->check($data);
        } catch (ValidateException $e) {
            return json([
                'code' => 400,
                'message' => $e->getMessage(),
                'data' => null,
                'request_id' => uniqid()
            ])->code(400);
        }

        // 检查是否选择自己作为父部门
        if (isset($data['parent_id']) && $data['parent_id'] == $data['id']) {
            return json([
                'code' => 400,
                'message' => '不能选择自己作为父部门',
                'data' => null,
                'request_id' => uniqid()
            ])->code(400);
        }

        // 检查是否选择自己的子部门作为父部门
        if (isset($data['parent_id']) && $data['parent_id'] > 0) {
            // 获取所有子部门ID
            $childrenIds = $this->getChildrenDepartmentIds($data['id']);
            if (in_array($data['parent_id'], $childrenIds)) {
                return json([
                    'code' => 400,
                    'message' => '不能选择子部门作为父部门',
                    'data' => null,
                    'request_id' => uniqid()
                ])->code(400);
            }
        }

        // 更新部门信息
        $department->save([
            'parent_id' => $data['parent_id'] ?? $department->parent_id,
            'name' => $data['name'] ?? $department->name,
            'order_num' => $data['order_num'] ?? $department->order_num,
            'status' => $data['status'] ?? $department->status,
        ]);

        return json([
            'code' => 200,
            'message' => '部门更新成功',
            'data' => null,
            'request_id' => uniqid()
        ]);
    }

    /**
     * 删除部门
     *
     * @param Request $request
     * @param int $id
     * @return \think\Response
     */
    public function delete(Request $request, $id)
    {
        if (!$id) {
            return json([
                'code' => 400,
                'message' => '部门ID不能为空',
                'data' => null,
                'request_id' => uniqid()
            ])->code(400);
        }

        // 检查是否有子部门
        $childCount = SysDepartment::where('parent_id', $id)->count();
        if ($childCount > 0) {
            return json([
                'code' => 400,
                'message' => '存在子部门，无法删除',
                'data' => null,
                'request_id' => uniqid()
            ])->code(400);
        }

        // 检查是否有用户使用该部门
        $userCount = SysUser::where('department_id', $id)->count();
        if ($userCount > 0) {
            return json([
                'code' => 400,
                'message' => '该部门下存在用户，无法删除',
                'data' => null,
                'request_id' => uniqid()
            ])->code(400);
        }

        // 删除部门
        SysDepartment::destroy($id);

        return json([
            'code' => 200,
            'message' => '部门删除成功',
            'data' => null,
            'request_id' => uniqid()
        ]);
    }

    /**
     * 更新部门状态
     *
     * @param Request $request
     * @return \think\Response
     */
    public function updateStatus(Request $request)
    {
        $id = $request->put('id');
        $status = $request->put('status');

        if (empty($id)) {
            return json([
                'code' => 400,
                'message' => '部门ID不能为空',
                'data' => null,
                'request_id' => uniqid()
            ])->code(400);
        }

        if (!in_array($status, [0, 1])) {
            return json([
                'code' => 400,
                'message' => '状态值无效',
                'data' => null,
                'request_id' => uniqid()
            ])->code(400);
        }

        $department = SysDepartment::find($id);
        if (!$department) {
            return json([
                'code' => 404,
                'message' => '部门不存在',
                'data' => null,
                'request_id' => uniqid()
            ])->code(404);
        }

        $department->status = $status;
        $department->save();

        return json([
            'code' => 200,
            'message' => '状态更新成功',
            'data' => null,
            'request_id' => uniqid()
        ]);
    }

    /**
     * 获取部门树形数据
     *
     * @param Request $request
     * @return \think\Response
     */
    public function tree(Request $request)
    {
        // 获取所有部门
        $list = SysDepartment::where('status', 1)
            ->order('order_num', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        // 构建树形结构
        $tree = $this->buildDepartmentTree($list);

        return json([
            'code' => 200,
            'message' => 'success',
            'data' => $tree,
            'request_id' => uniqid()
        ]);
    }

    /**
     * 构建部门树形结构
     *
     * @param array $departments
     * @param int $parentId
     * @return array
     */
    private function buildDepartmentTree(array $departments, int $parentId = 0)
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
     * 获取所有子部门ID
     *
     * @param int $departmentId
     * @return array
     */
    private function getChildrenDepartmentIds(int $departmentId)
    {
        $ids = [];
        $children = SysDepartment::where('parent_id', $departmentId)->column('id');

        foreach ($children as $childId) {
            $ids[] = $childId;
            $ids = array_merge($ids, $this->getChildrenDepartmentIds($childId));
        }

        return $ids;
    }
}
