<?php

declare(strict_types=1);

namespace app\controller\system;

use app\BaseController;
use app\model\SysMenu;
use app\model\SysRoleMenu;
use app\model\SysUserRole;
use app\validate\MenuValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\Request;

/**
 * 菜单管理控制器
 */
class MenuController extends BaseController
{
    /**
     * 获取菜单列表
     *
     * @param Request $request
     * @return \think\Response
     */
    public function list(Request $request)
    {
        // 获取查询参数
        $name = $request->param('keywords', '');
        $status = $request->param('status', '');
        $type = $request->param('type', '');

        // 构建查询条件
        $where = [];
        if (!empty($name)) {
            $where[] = ['name|title|perms', 'like', "%{$name}%"];
        }
        if ($status !== '') {
            $where[] = ['status', '=', $status];
        }
        if ($type !== '') {
            $where[] = ['type', '=', $type];
        }

        // 查询菜单列表
        $list = SysMenu::where($where)
            ->order('order_num', 'asc')
            ->order('id', 'asc')
            ->select();

        $menuArray = $list->toArray();

        // 如果是关键词搜索且有结果
        if (!empty($name) && !empty($menuArray)) {
            // 获取所有匹配菜单的ID
            $menuIds = array_column($menuArray, 'id');

            // 获取这些菜单的所有父菜单ID
            $parentIds = [];
            foreach ($menuArray as $menu) {
                $this->findParentIds($menu['parent_id'], $parentIds);
            }

            // 如果有父菜单ID，则查询这些父菜单
            if (!empty($parentIds)) {
                $parentMenus = SysMenu::whereIn('id', $parentIds)
                    ->order('order_num', 'asc')
                    ->order('id', 'asc')
                    ->select()
                    ->toArray();

                // 合并菜单数据，保持唯一性
                foreach ($parentMenus as $parentMenu) {
                    if (!in_array($parentMenu['id'], $menuIds)) {
                        $menuArray[] = $parentMenu;
                        $menuIds[] = $parentMenu['id'];
                    }
                }
            }
        }

        // 将菜单列表构建成树形结构
        $tree = $this->buildMenuTree($menuArray);

        // 如果关键词搜索后没有树形结构（可能只有孤立节点）
        if (empty($tree) && !empty($menuArray)) {
            return $this->success($menuArray, '操作成功', 0);
        }

        return $this->success($tree, '操作成功', 0);
    }

    /**
     * 获取菜单详情
     *
     * @param Request $request
     * @param int $id
     * @return \think\Response
     */
    public function read(Request $request, $id)
    {
        $menu = SysMenu::find($id);
        if (!$menu) {
            return $this->error('菜单不存在', null, 404);
        }

        return $this->success($menu, '操作成功', 0);
    }

    /**
     * 新增菜单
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
            validate(MenuValidate::class)->scene('create')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage(), null, 400);
        }

        // 验证父菜单
        if (isset($data['parent_id']) && $data['parent_id'] > 0) {
            $parentMenu = SysMenu::find($data['parent_id']);
            if (!$parentMenu) {
                return $this->error('父菜单不存在', null, 400);
            }
        }

        // 创建菜单
        $menu = new SysMenu();
        $menu->save([
            'parent_id' => $data['parent_id'] ?? 0,
            'name' => $data['name'],
            'title' => $data['title'] ?? '',
            'path' => $data['path'] ?? '',
            'component' => $data['component'] ?? '',
            'redirect' => $data['redirect'] ?? '',
            'perms' => $data['perms'] ?? '',
            'type' => $data['type'] ?? 0,
            'icon' => $data['icon'] ?? '',
            'el_icon' => $data['el_icon'] ?? '',
            'svg_icon' => $data['svg_icon'] ?? '',
            'order_num' => $data['order_num'] ?? 0,
            'hidden' => $data['hidden'] ?? 0,
            'status' => $data['status'] ?? 1,
            'keep_alive' => $data['keep_alive'] ?? 0,
            'always_show' => $data['always_show'] ?? 0,
            'active_menu' => $data['active_menu'] ?? '',
            'breadcrumb' => $data['breadcrumb'] ?? 1,
            'affix' => $data['affix'] ?? 0,
            'remark' => $data['remark'] ?? '',
        ]);

        return $this->success(['id' => $menu->id], '添加成功', 0);
    }

    /**
     * 更新菜单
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
            return $this->error('菜单ID不能为空', null, 400);
        }

        // 检查菜单是否存在
        $menu = SysMenu::find($data['id']);
        if (!$menu) {
            return $this->error('菜单不存在', null, 404);
        }

        // 验证数据
        try {
            validate(MenuValidate::class)->scene('update')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage(), null, 400);
        }

        // 检查是否选择自己作为父菜单
        if (isset($data['parent_id']) && $data['parent_id'] == $data['id']) {
            return $this->error('不能选择自己作为父菜单', null, 400);
        }

        // 检查是否选择自己的子菜单作为父菜单
        if (isset($data['parent_id']) && $data['parent_id'] > 0) {
            // 获取所有子菜单ID
            $childrenIds = $this->getChildrenMenuIds($data['id']);
            if (in_array($data['parent_id'], $childrenIds)) {
                return $this->error('不能选择子菜单作为父菜单', null, 400);
            }
        }

        // 更新菜单信息
        $menu->save([
            'parent_id' => $data['parent_id'] ?? $menu->parent_id,
            'name' => $data['name'] ?? $menu->name,
            'title' => $data['title'] ?? $menu->title,
            'path' => $data['path'] ?? $menu->path,
            'component' => $data['component'] ?? $menu->component,
            'redirect' => $data['redirect'] ?? $menu->redirect,
            'perms' => $data['perms'] ?? $menu->perms,
            'type' => $data['type'] ?? $menu->type,
            'icon' => $data['icon'] ?? $menu->icon,
            'el_icon' => $data['el_icon'] ?? $menu->el_icon,
            'svg_icon' => $data['svg_icon'] ?? $menu->svg_icon,
            'order_num' => $data['order_num'] ?? $menu->order_num,
            'hidden' => $data['hidden'] ?? $menu->hidden,
            'status' => $data['status'] ?? $menu->status,
            'keep_alive' => $data['keep_alive'] ?? $menu->keep_alive,
            'always_show' => $data['always_show'] ?? $menu->always_show,
            'active_menu' => $data['active_menu'] ?? $menu->active_menu,
            'breadcrumb' => $data['breadcrumb'] ?? $menu->breadcrumb,
            'affix' => $data['affix'] ?? $menu->affix,
            'remark' => $data['remark'] ?? $menu->remark,
        ]);

        return $this->success(null, '修改成功', 0);
    }

    /**
     * 删除菜单
     *
     * @param Request $request
     * @param int $id
     * @return \think\Response
     */
    public function delete(Request $request, $id)
    {
        if (!$id) {
            return $this->error('菜单ID不能为空', null, 400);
        }

        // 检查是否有子菜单
        $childCount = SysMenu::where('parent_id', $id)->count();
        if ($childCount > 0) {
            return $this->error('存在子菜单，无法删除', null, 400);
        }

        Db::startTrans();
        try {
            // 删除菜单
            SysMenu::destroy($id);

            // 删除角色菜单关联
            SysRoleMenu::where('menu_id', $id)->delete();

            Db::commit();
            return $this->success(null, '删除成功', 0);
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('删除失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新菜单状态
     *
     * @param Request $request
     * @return \think\Response
     */
    public function updateStatus(Request $request)
    {
        $id = $request->put('id');
        $status = $request->put('status');

        if (empty($id)) {
            return $this->error('菜单ID不能为空', null, 400);
        }

        if (!in_array($status, [0, 1])) {
            return $this->error('状态值无效', null, 400);
        }

        $menu = SysMenu::find($id);
        if (!$menu) {
            return $this->error('菜单不存在', null, 404);
        }

        $menu->status = $status;
        $menu->save();

        return $this->success(null, '状态修改成功', 0);
    }

    /**
     * 更新指定菜单的状态
     *
     * @param Request $request
     * @param int $id
     * @return \think\Response
     */
    public function updateStatusById(Request $request, $id)
    {
        $status = $request->put('status');

        if (empty($id)) {
            return $this->error('菜单ID不能为空', null, 400);
        }

        if (!in_array($status, [0, 1])) {
            return $this->error('状态值无效', null, 400);
        }

        $menu = SysMenu::find($id);
        if (!$menu) {
            return $this->error('菜单不存在', null, 404);
        }

        $menu->status = $status;
        $menu->save();

        return $this->success(null, '状态修改成功', 0);
    }

    /**
     * 获取菜单树形数据
     *
     * @param Request $request
     * @return \think\Response
     */
    public function tree(Request $request)
    {
        // 获取所有菜单
        $list = SysMenu::where('status', 1)
            ->order('order_num', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        // 构建树形结构
        $tree = $this->buildMenuTree($list);

        // 方案二：如果没有顶级节点，查找最顶层的节点作为根
        if (empty($tree)) {
            // 找出所有被引用为父节点但自身不存在的ID
            $allParentIds = array_unique(array_column($list, 'parent_id'));
            $existingIds = array_column($list, 'id');
            $missingRootIds = array_diff($allParentIds, $existingIds);

            if (!empty($missingRootIds)) {
                // 对于每个不存在的父节点ID，查找以它为父的节点
                foreach ($missingRootIds as $rootId) {
                    $subTree = $this->buildMenuTree($list, $rootId);
                    $tree = array_merge($tree ?? [], $subTree);
                }
            }
        }

        return $this->success($tree, '操作成功', 0);
    }

    /**
     * 根据角色获取菜单树
     *
     * @param Request $request
     * @param int $roleId
     * @return \think\Response
     */
    public function roleMenuTree(Request $request, $roleId)
    {
        // 获取所有菜单
        $menus = SysMenu::where('status', 1)
            ->order('order_num', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        // 获取角色已有菜单
        $roleMenus = SysRoleMenu::where('role_id', $roleId)
            ->column('menu_id');

        // 构建树形结构
        $tree = $this->buildMenuTree($menus);

        return $this->success([
            'menus' => $tree,
            'checkedKeys' => $roleMenus
        ], '操作成功', 0);
    }

    /**
     * 构建菜单树形结构
     *
     * @param array $menus
     * @param int $parentId
     * @return array
     */
    private function buildMenuTree(array $menus, int $parentId = 0)
    {
        $tree = [];

        foreach ($menus as $menu) {
            if ($menu['parent_id'] == $parentId) {
                $children = $this->buildMenuTree($menus, $menu['id']);

                if (!empty($children)) {
                    $menu['children'] = $children;
                }

                $tree[] = $menu;
            }
        }

        return $tree;
    }

    /**
     * 获取所有子菜单ID
     *
     * @param int $menuId
     * @return array
     */
    private function getChildrenMenuIds(int $menuId)
    {
        $ids = [];
        $children = SysMenu::where('parent_id', $menuId)->column('id');

        foreach ($children as $childId) {
            $ids[] = $childId;
            $ids = array_merge($ids, $this->getChildrenMenuIds($childId));
        }

        return $ids;
    }

    /**
     * 获取菜单树形数据（带角色筛选条件）
     * 
     * 根据当前登录用户的角色获取对应的菜单树，或通过参数指定角色ID
     *
     * @param Request $request
     * @param int $roleId 角色ID（可选）
     * @return \think\Response
     */
    public function treeWithRole(Request $request, $roleId = null)
    {
        // 存储需要查询的角色ID数组
        $roleIds = [];

        // 如果提供了roleId参数，直接使用
        if ($roleId) {
            $roleIds[] = $roleId;
        } else {
            // 从请求中获取当前登录用户ID
            $userId = $request->userInfo['uid'] ?? 0;

            // 如果有用户ID
            if ($userId) {
                // 查询用户拥有的所有角色ID
                $roleIds = SysUserRole::where('user_id', $userId)
                    ->column('role_id');
            }

            // 如果用户没有任何角色，返回空数组
            if (empty($roleIds)) {
                return $this->success([], '操作成功', 0);
            }
        }

        // 获取角色拥有的菜单ID列表（可能有多个角色）
        $roleMenuIds = SysRoleMenu::whereIn('role_id', $roleIds)
            ->column('menu_id');

        // 如果角色没有任何菜单权限，则返回空数组
        if (empty($roleMenuIds)) {
            return $this->success([], '操作成功', 0);
        }

        // 使用关联数组存储菜单，确保菜单ID的唯一性
        $menuMap = [];

        // 查询角色有权限的菜单
        $roleMenus = SysMenu::whereIn('id', $roleMenuIds)
            ->where('status', 1)
            ->order('order_num', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        // 将角色菜单添加到菜单映射中，并标记为有权限
        foreach ($roleMenus as $menu) {
            $menu['has_permission'] = true;
            $menuMap[$menu['id']] = $menu;
        }

        // 查找这些菜单的所有父级菜单ID
        $parentIds = [];
        foreach ($roleMenus as $menu) {
            if ($menu['parent_id'] > 0 && !isset($menuMap[$menu['parent_id']])) {
                $this->findParentIds($menu['parent_id'], $parentIds);
            }
        }

        // 如果有需要额外查询的父级菜单
        if (!empty($parentIds)) {
            // 查询这些父级菜单
            $parentMenus = SysMenu::whereIn('id', $parentIds)
                ->where('status', 1)
                ->select()
                ->toArray();

            // 将父级菜单添加到菜单映射中，标记为无权限
            foreach ($parentMenus as $menu) {
                $menu['has_permission'] = in_array($menu['id'], $roleMenuIds);
                $menuMap[$menu['id']] = $menu;
            }
        }

        // 将菜单映射转换为数组
        $allMenus = array_values($menuMap);

        // 构建树形结构
        $menuTree = $this->buildMenuTree($allMenus);

        return $this->success($menuTree, '操作成功', 0);
    }

    /**
     * 递归查找所有父级菜单ID
     * 
     * @param int $parentId 父菜单ID
     * @param array &$parentIds 收集的父级菜单ID
     */
    private function findParentIds($parentId, &$parentIds)
    {
        if ($parentId <= 0 || in_array($parentId, $parentIds)) {
            return;
        }

        $parentIds[] = $parentId;

        $parent = SysMenu::where('id', $parentId)->find();
        if ($parent && $parent['parent_id'] > 0) {
            $this->findParentIds($parent['parent_id'], $parentIds);
        }
    }
}
