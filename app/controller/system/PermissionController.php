<?php

declare(strict_types=1);

namespace app\controller\system;

use app\BaseController;
use app\model\SysPermission;
use app\model\SysMenu;
use app\validate\PermissionValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\Request;

/**
 * 权限管理控制器
 */
class PermissionController extends BaseController
{
    /**
     * 获取权限列表
     *
     * @param Request $request
     * @return \think\Response
     */
    public function list(Request $request)
    {
        // 获取查询参数
        $page = $request->param('pageNum/d', 1);
        $pageSize = $request->param('pageSize/d', 10);
        $type = $request->param('type', '');
        $keywords = $request->param('keywords', '');
        $moduleId = $request->param('module_id/d', '');
        $menuId = $request->param('menu_id/d', '');
        $status = $request->param('status', '');

        // 构建查询条件
        $where = [];
        if (!empty($keywords)) {
            $where[] = ['name|code', 'like', "%{$keywords}%"];
        }
        if ($type !== '') {
            $where[] = ['type', '=', $type];
        }
        if (!empty($moduleId)) {
            $where[] = ['module_id', '=', $moduleId];
        }
        if (!empty($menuId)) {
            $where[] = ['menu_id', '=', $menuId];
        }
        if ($status !== '') {
            $where[] = ['status', '=', $status];
        }

        // 查询权限列表
        $list = SysPermission::where($where)
            ->order('type', 'asc')
            ->order('id', 'asc')
            ->paginate([
                'list_rows' => $pageSize,
                'page' => $page,
                'var_page' => 'page',
            ]);

        return $this->success([
            'list' => $list->items(),
            'total' => $list->total()
        ], '操作成功', 0);
    }

    /**
     * 获取权限详情
     *
     * @param Request $request
     * @param int $id
     * @return \think\Response
     */
    public function read(Request $request, $id)
    {
        $permission = SysPermission::find($id);
        if (!$permission) {
            return $this->error('权限不存在', null, 404);
        }

        return $this->success($permission, '操作成功', 0);
    }

    /**
     * 新增权限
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
            validate(PermissionValidate::class)->scene('create')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage(), null, 400);
        }

        // 检查父权限
        if (!empty($data['parent_id'])) {
            $parent = SysPermission::find($data['parent_id']);
            if (!$parent) {
                return $this->error('父权限不存在', null, 400);
            }

            // 检查父权限类型是否匹配
            if (($data['type'] == 1 && $parent['type'] != 0) ||
                ($data['type'] == 2 && $parent['type'] != 1)
            ) {
                return $this->error('父权限类型不匹配', null, 400);
            }
        }

        // 检查菜单ID
        if (!empty($data['menu_id'])) {
            $menu = SysMenu::find($data['menu_id']);
            if (!$menu) {
                return $this->error('菜单不存在', null, 400);
            }
            if (empty($data['menu_name'])) {
                $data['menu_name'] = $menu->title ?: $menu->name;
            }
        }

        // 检查模块ID
        if (!empty($data['module_id'])) {
            $module = SysMenu::find($data['module_id']);
            if (!$module) {
                return $this->error('模块不存在', null, 400);
            }
            if (empty($data['module_name'])) {
                $data['module_name'] = $module->title ?: $module->name;
            }
        }

        // 创建权限
        $permission = new SysPermission();
        $permission->save([
            'name' => $data['name'],
            'code' => $data['code'],
            'type' => $data['type'],
            'parent_id' => $data['parent_id'] ?? null,
            'module_id' => $data['module_id'] ?? 0,
            'module_name' => $data['module_name'] ?? '',
            'menu_id' => $data['menu_id'] ?? 0,
            'menu_name' => $data['menu_name'] ?? '',
            'description' => $data['description'] ?? '',
            'status' => $data['status'] ?? 1,
        ]);

        return $this->success(['id' => $permission->id], '添加成功', 0);
    }

    /**
     * 更新权限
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
            return $this->error('权限ID不能为空', null, 400);
        }

        // 检查权限是否存在
        $permission = SysPermission::find($data['id']);
        if (!$permission) {
            return $this->error('权限不存在', null, 404);
        }

        // 验证数据
        try {
            validate(PermissionValidate::class)->scene('update')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage(), null, 400);
        }

        // 检查是否选择自己作为父权限
        if (isset($data['parent_id']) && $data['parent_id'] == $data['id']) {
            return $this->error('不能选择自己作为父权限', null, 400);
        }

        // 检查父权限
        if (!empty($data['parent_id'])) {
            $parent = SysPermission::find($data['parent_id']);
            if (!$parent) {
                return $this->error('父权限不存在', null, 400);
            }

            // 检查父权限类型是否匹配
            $type = $data['type'] ?? $permission->type;
            if (($type == 1 && $parent['type'] != 0) ||
                ($type == 2 && $parent['type'] != 1)
            ) {
                return $this->error('父权限类型不匹配', null, 400);
            }

            // 检查是否选择子权限作为父权限
            $childrenIds = $this->getChildrenPermissionIds($permission->id);
            if (in_array($data['parent_id'], $childrenIds)) {
                return $this->error('不能选择子权限作为父权限', null, 400);
            }
        }

        // 检查菜单ID
        if (!empty($data['menu_id'])) {
            $menu = SysMenu::find($data['menu_id']);
            if (!$menu) {
                return $this->error('菜单不存在', null, 400);
            }
            if (empty($data['menu_name'])) {
                $data['menu_name'] = $menu->title ?: $menu->name;
            }
        }

        // 检查模块ID
        if (!empty($data['module_id'])) {
            $module = SysMenu::find($data['module_id']);
            if (!$module) {
                return $this->error('模块不存在', null, 400);
            }
            if (empty($data['module_name'])) {
                $data['module_name'] = $module->title ?: $module->name;
            }
        }

        // 更新权限信息
        $permission->save([
            'name' => $data['name'] ?? $permission->name,
            'type' => $data['type'] ?? $permission->type,
            'parent_id' => isset($data['parent_id']) ? $data['parent_id'] : $permission->parent_id,
            'module_id' => $data['module_id'] ?? $permission->module_id,
            'module_name' => isset($data['module_name']) ? $data['module_name'] : $permission->module_name,
            'menu_id' => $data['menu_id'] ?? $permission->menu_id,
            'menu_name' => isset($data['menu_name']) ? $data['menu_name'] : $permission->menu_name,
            'description' => $data['description'] ?? $permission->description,
            'status' => $data['status'] ?? $permission->status,
        ]);

        return $this->success(null, '修改成功', 0);
    }

    /**
     * 删除权限
     *
     * @param Request $request
     * @param int $id
     * @return \think\Response
     */
    public function delete(Request $request, $id)
    {
        if (!$id) {
            return $this->error('权限ID不能为空', null, 400);
        }

        Db::startTrans();
        try {
            // 删除权限
            SysPermission::destroy($id);

            // 删除角色权限关联
            Db::name('sys_role_permission')->where('permission_id', $id)->delete();

            Db::commit();
            return $this->success(null, '删除成功', 0);
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('删除失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新权限状态
     *
     * @param Request $request
     * @return \think\Response
     */
    public function updateStatus(Request $request)
    {
        $id = $request->put('id');
        $status = $request->put('status');

        if (empty($id)) {
            return $this->error('权限ID不能为空', null, 400);
        }

        if (!in_array($status, [0, 1])) {
            return $this->error('状态值无效', null, 400);
        }

        $permission = SysPermission::find($id);
        if (!$permission) {
            return $this->error('权限不存在', null, 404);
        }

        $permission->status = $status;
        $permission->save();

        return $this->success(null, '状态修改成功', 0);
    }

    /**
     * 获取模块选项
     *
     * @param Request $request
     * @return \think\Response
     */
    public function modules(Request $request)
    {
        // 从菜单表获取所有类型为目录(type=0)的菜单作为模块
        $modules = SysMenu::where('type', 0)
            ->where('status', 1)
            ->field('id, name, title')
            ->select()
            ->each(function ($item) {
                // 添加value和label字段，用于前端选择器
                $item['value'] = $item['id'];
                $item['label'] = $item['title'] ?: $item['name'];  // 优先使用title字段
                return $item;
            });

        return $this->success($modules, '操作成功', 0);
    }

    /**
     * 获取菜单选项
     *
     * @param Request $request
     * @param int $moduleId 模块ID（菜单表中的顶级目录ID）
     * @return \think\Response
     */
    public function menus(Request $request, $moduleId = 0)
    {
        // 构建查询条件
        $where = [
            ['status', '=', 1],
            ['type', '=', 1]  // 只获取类型为菜单的项
        ];

        // 如果提供了模块ID，则只获取该模块下的菜单
        if ($moduleId > 0) {
            $where[] = ['parent_id', '=', $moduleId];
        }

        // 获取菜单
        $menus = SysMenu::where($where)
            ->field('id, name, title, parent_id')
            ->select()
            ->each(function ($item) {
                // 添加value和label字段，用于前端选择器
                $item['value'] = $item['id'];
                $item['label'] = $item['title'] ?: $item['name'];  // 优先使用title字段
                return $item;
            })
            ->toArray();

        return $this->success($menus, '操作成功', 0);
    }

    /**
     * 获取角色的权限
     *
     * @param Request $request
     * @param int $roleId
     * @return \think\Response
     */
    public function rolePermissions(Request $request, $roleId)
    {
        if (empty($roleId)) {
            return $this->error('角色ID不能为空', null, 400);
        }

        // 获取角色权限ID
        $permissionIds = Db::name('sys_role_permission')
            ->where('role_id', $roleId)
            ->column('permission_id');

        return $this->success($permissionIds, '操作成功', 0);
    }

    /**
     * 获取权限树
     *
     * @param Request $request
     * @return \think\Response
     */
    public function tree(Request $request)
    {
        // 获取所有权限
        $permissions = SysPermission::where('status', 1)
            ->field('id, name, type, parent_id, module_id, module_name, menu_id, menu_name, code')
            ->order('type', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        // 构建权限树
        $tree = $this->buildPermissionTree($permissions);

        return $this->success($tree, '操作成功', 0);
    }

    /**
     * 构建权限树形结构（基于parent_id字段）
     * 
     * @param array $permissions
     * @param int|null $parentId
     * @return array
     */
    private function buildPermissionTree(array $permissions, $parentId = null)
    {
        $tree = [];

        foreach ($permissions as $permission) {
            // 转换null为0以便比较
            $permParentId = $permission['parent_id'] === null ? null : $permission['parent_id'];
            $compareParentId = $parentId === null ? null : $parentId;

            if ($permParentId === $compareParentId) {
                $node = [
                    'id' => $permission['id'],
                    'name' => $permission['name'],
                    'type' => $permission['type'],
                    'code' => $permission['code'],
                    'checked' => false
                ];

                // 添加其他字段
                if ($permission['type'] > 0) {
                    $node['module_id'] = $permission['module_id'];
                    $node['module_name'] = $permission['module_name'];
                }

                if ($permission['type'] == 2) {
                    $node['menu_id'] = $permission['menu_id'];
                    $node['menu_name'] = $permission['menu_name'];
                }

                // 递归查找子权限
                $children = $this->buildPermissionTree($permissions, $permission['id']);
                if (!empty($children)) {
                    $node['children'] = $children;
                } else {
                    $node['children'] = [];
                }

                $tree[] = $node;
            }
        }

        return $tree;
    }

    /**
     * 获取所有子权限ID
     *
     * @param int $permissionId
     * @return array
     */
    private function getChildrenPermissionIds(int $permissionId)
    {
        $ids = [];
        $children = SysPermission::where('parent_id', $permissionId)->column('id');

        foreach ($children as $childId) {
            $ids[] = $childId;
            $ids = array_merge($ids, $this->getChildrenPermissionIds($childId));
        }

        return $ids;
    }

    /**
     * 获取所有权限列表（不分页）
     *
     * @param Request $request
     * @return \think\Response
     */
    public function all(Request $request)
    {
        // 获取查询参数
        $type = $request->param('type', '');
        $keywords = $request->param('keywords', '');
        $moduleId = $request->param('module_id/d', '');
        $menuId = $request->param('menu_id/d', '');
        $status = $request->param('status', '');

        // 构建查询条件
        $where = [];
        if (!empty($keywords)) {
            $where[] = ['name|code', 'like', "%{$keywords}%"];
        }
        if ($type !== '') {
            $where[] = ['type', '=', $type];
        }
        if (!empty($moduleId)) {
            $where[] = ['module_id', '=', $moduleId];
        }
        if (!empty($menuId)) {
            $where[] = ['menu_id', '=', $menuId];
        }
        if ($status !== '') {
            $where[] = ['status', '=', $status];
        }

        // 查询所有权限（不分页）
        $list = SysPermission::where($where)
            ->order('type', 'asc')
            ->order('id', 'asc')
            ->select();

        return $this->success($list, '操作成功', 0);
    }
}
