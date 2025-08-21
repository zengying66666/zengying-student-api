<?php

declare(strict_types=1);

namespace app\controller\system;

use app\BaseController;
use app\model\SysRole;
use app\model\SysRoleMenu;
use app\model\SysMenu;
use app\validate\RoleValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\Request;

/**
 * 角色管理控制器
 */
class RoleController extends BaseController
{
    /**
     * 获取角色列表
     *
     * @param Request $request
     * @return \think\Response
     */
    public function list(Request $request)
    {
        // 获取查询参数
        $page = $request->param('pageNum/d', $request->param('page/d', 1));
        $pageSize = $request->param('pageSize/d', 10);
        $keyword = $request->param('keywords', '');
        $status = $request->param('status', '');
        $isMiddleLeader = $request->param('isMiddleLeader', '');
        $roleId = $request->param('roleId/d', '');

        // 构建查询条件
        $where = [];
        if (!empty($keyword)) {
            $where[] = ['name', 'like', "%{$keyword}%"];
            $where[] = ['role_key', 'like', "%{$keyword}%"];
        }
        if ($status !== '') {
            $where[] = ['status', '=', $status];
        }
        if ($isMiddleLeader !== '') {
            $where[] = ['is_middle_leader', '=', $isMiddleLeader];
        }
        if ($roleId !== '') {
            $where[] = ['id', '=', $roleId];
        }

        // 查询角色列表
        $list = SysRole::where($where)
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->paginate([
                'list_rows' => $pageSize,
                'page' => $page,
                'var_page' => 'page',
            ]);

        return json([
            'code' => 200,
            'message' => 'success',
            'data' => [
                'list' => $list->items(),
                'total' => $list->total(),
                'page' => $list->currentPage(),
                'pageSize' => $list->listRows(),
            ],
            'request_id' => uniqid()
        ]);
    }

    /**
     * 获取所有角色（不分页）
     *
     * @param Request $request
     * @return \think\Response
     */
    public function listAll(Request $request)
    {
        $status = $request->param('status', 1);

        // 查询启用状态的所有角色
        $list = SysRole::where('status', $status)
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select();

        return json([
            'code' => 200,
            'message' => 'success',
            'data' => ['list' => $list],
            'request_id' => uniqid()
        ]);
    }

    /**
     * 获取角色详情
     *
     * @param Request $request
     * @param int $id
     * @return \think\Response
     */
    public function read(Request $request, $id)
    {
        $role = SysRole::find($id);
        if (!$role) {
            return json([
                'code' => 404,
                'message' => '角色不存在',
                'data' => null,
                'request_id' => uniqid()
            ])->code(404);
        }

        return json([
            'code' => 200,
            'message' => 'success',
            'data' => $role,
            'request_id' => uniqid()
        ]);
    }

    /**
     * 新增角色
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
            validate(RoleValidate::class)->scene('create')->check($data);
        } catch (ValidateException $e) {
            return json([
                'code' => 400,
                'message' => $e->getMessage(),
                'data' => null,
                'request_id' => uniqid()
            ])->code(400);
        }

        // 创建角色
        $role = new SysRole();
        $role->save([
            'name' => $data['name'],
            'role_key' => $data['role_key'],
            'status' => $data['status'] ?? 1,
            'sort' => $data['sort'] ?? 0,
            'remark' => $data['remark'] ?? '',
        ]);

        return json([
            'code' => 200,
            'message' => '角色创建成功',
            'data' => ['id' => $role->id],
            'request_id' => uniqid()
        ]);
    }

    /**
     * 更新角色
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
                'message' => '角色ID不能为空',
                'data' => null,
                'request_id' => uniqid()
            ])->code(400);
        }

        // 检查角色是否存在
        $role = SysRole::find($data['id']);
        if (!$role) {
            return json([
                'code' => 404,
                'message' => '角色不存在',
                'data' => null,
                'request_id' => uniqid()
            ])->code(404);
        }

        // 验证数据
        try {
            validate(RoleValidate::class)->scene('update')->check($data);
        } catch (ValidateException $e) {
            return json([
                'code' => 400,
                'message' => $e->getMessage(),
                'data' => null,
                'request_id' => uniqid()
            ])->code(400);
        }

        // 更新角色信息
        $role->save([
            'name' => $data['name'] ?? $role->name,
            'status' => $data['status'] ?? $role->status,
            'sort' => $data['sort'] ?? $role->sort,
            'remark' => $data['remark'] ?? $role->remark,
        ]);

        return json([
            'code' => 200,
            'message' => '角色更新成功',
            'data' => null,
            'request_id' => uniqid()
        ]);
    }

    /**
     * 删除角色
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
                'message' => '角色ID不能为空',
                'data' => null,
                'request_id' => uniqid()
            ])->code(400);
        }

        Db::startTrans();
        try {
            // 删除角色
            SysRole::destroy($id);

            // 删除角色菜单关联
            SysRoleMenu::where('role_id', $id)->delete();

            // 删除角色权限关联
            Db::name('sys_role_permission')->where('role_id', $id)->delete();

            // 删除用户角色关联
            Db::name('sys_user_role')->where('role_id', $id)->delete();

            Db::commit();
            return json([
                'code' => 200,
                'message' => '角色删除成功',
                'data' => null,
                'request_id' => uniqid()
            ]);
        } catch (\Exception $e) {
            Db::rollback();
            return json([
                'code' => 500,
                'message' => '角色删除失败: ' . $e->getMessage(),
                'data' => null,
                'request_id' => uniqid()
            ])->code(500);
        }
    }

    /**
     * 更新角色状态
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
                'message' => '角色ID不能为空',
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

        $role = SysRole::find($id);
        if (!$role) {
            return json([
                'code' => 404,
                'message' => '角色不存在',
                'data' => null,
                'request_id' => uniqid()
            ])->code(404);
        }

        $role->status = $status;
        $role->save();

        return json([
            'code' => 200,
            'message' => '状态更新成功',
            'data' => null,
            'request_id' => uniqid()
        ]);
    }

    /**
     * 获取角色菜单权限
     *
     * @param Request $request
     * @param int $roleId
     * @return \think\Response
     */
    public function menus(Request $request, $roleId)
    {
        if (!$roleId) {
            return json([
                'code' => 400,
                'message' => '角色ID不能为空',
                'data' => null,
                'request_id' => uniqid()
            ])->code(400);
        }

        // 检查角色是否存在
        $role = SysRole::find($roleId);
        if (!$role) {
            return json([
                'code' => 404,
                'message' => '角色不存在',
                'data' => null,
                'request_id' => uniqid()
            ])->code(404);
        }

        // 获取角色菜单ID
        $menuIds = SysRoleMenu::where('role_id', $roleId)->column('menu_id');

        return json([
            'code' => 200,
            'message' => 'success',
            'data' => $menuIds,
            'request_id' => uniqid()
        ]);
    }

    /**
     * 分配角色菜单权限
     *
     * @param Request $request
     * @return \think\Response
     */
    public function assignMenus(Request $request)
    {
        $roleId = $request->put('role_id');
        $menuIds = $request->put('menu_ids');

        if (empty($roleId)) {
            return json([
                'code' => 400,
                'message' => '角色ID不能为空',
                'data' => null,
                'request_id' => uniqid()
            ])->code(400);
        }

        if (!is_array($menuIds)) {
            return json([
                'code' => 400,
                'message' => '菜单ID列表格式错误',
                'data' => null,
                'request_id' => uniqid()
            ])->code(400);
        }

        // 检查角色是否存在
        $role = SysRole::find($roleId);
        if (!$role) {
            return json([
                'code' => 404,
                'message' => '角色不存在',
                'data' => null,
                'request_id' => uniqid()
            ])->code(404);
        }

        Db::startTrans();
        try {
            // 删除旧菜单权限
            SysRoleMenu::where('role_id', $roleId)->delete();

            // 添加新菜单权限
            if (!empty($menuIds)) {
                $menuData = [];
                foreach ($menuIds as $menuId) {
                    $menuData[] = [
                        'role_id' => $roleId,
                        'menu_id' => $menuId
                    ];
                }
                (new SysRoleMenu())->saveAll($menuData);
            }

            Db::commit();
            return json([
                'code' => 200,
                'message' => '菜单权限分配成功',
                'data' => null,
                'request_id' => uniqid()
            ]);
        } catch (\Exception $e) {
            Db::rollback();
            return json([
                'code' => 500,
                'message' => '菜单权限分配失败: ' . $e->getMessage(),
                'data' => null,
                'request_id' => uniqid()
            ])->code(500);
        }
    }
}
