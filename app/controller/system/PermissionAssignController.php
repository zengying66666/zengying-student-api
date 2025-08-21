<?php

declare(strict_types=1);

namespace app\controller\system;

use app\BaseController;
use app\model\SysRole;
use app\model\SysRolePermission;
use app\model\SysRoleMenu;
use app\model\SysMenu;
use app\model\SysPermission;
use think\facade\Db;
use think\Request;

/**
 * 权限分配控制器
 */
class PermissionAssignController extends BaseController
{
    /**
     * 分配角色权限，同时处理关联菜单
     *
     * @param Request $request
     * @return \think\Response
     */
    public function assign(Request $request)
    {
        $roleId = $request->post('role_id');
        $permissionIds = $request->post('permission_ids', []);

        if (empty($roleId)) {
            return $this->error('角色ID不能为空', null, 400);
        }

        if (!is_array($permissionIds)) {
            return $this->error('权限ID列表格式错误', null, 400);
        }

        // 检查角色是否存在
        $role = SysRole::find($roleId);
        if (!$role) {
            return $this->error('角色不存在', null, 404);
        }

        // 获取所有相关数据，减少数据库查询次数
        Db::startTrans();
        try {
            // 1. 处理权限分配 - 使用高效的直接SQL操作替代模型操作

            // 先删除该角色的所有权限
            Db::name('sys_role_permission')->where('role_id', $roleId)->delete();

            // 批量插入新权限，减小批次大小以提高性能
            if (!empty($permissionIds)) {
                $permissionData = [];
                foreach ($permissionIds as $permissionId) {
                    $permissionData[] = [
                        'role_id' => $roleId,
                        'permission_id' => $permissionId
                    ];
                }

                // 批次大小改为200，避免过大的批量插入
                $chunks = array_chunk($permissionData, 200);
                foreach ($chunks as $chunk) {
                    Db::name('sys_role_permission')->insertAll($chunk);
                }
            }

            // 2. 处理菜单分配 - 一次性获取所有需要的菜单ID
            $menuIds = [];
            if (!empty($permissionIds)) {
                // 获取权限对应的菜单ID
                $menuIds = Db::name('sys_permission')
                    ->whereIn('id', $permissionIds)
                    ->where('menu_id', '>', 0)
                    ->column('menu_id');

                // 去重菜单ID
                $menuIds = array_unique($menuIds);
            }

            // 删除角色当前所有菜单关联
            Db::name('sys_role_menu')->where('role_id', $roleId)->delete();

            // 批量添加新的菜单关联
            if (!empty($menuIds)) {
                $menuData = [];
                foreach ($menuIds as $menuId) {
                    $menuData[] = [
                        'role_id' => $roleId,
                        'menu_id' => $menuId
                    ];
                }

                // 批次大小设为200
                $chunks = array_chunk($menuData, 200);
                foreach ($chunks as $chunk) {
                    Db::name('sys_role_menu')->insertAll($chunk);
                }
            }

            Db::commit();
            return $this->success(null, '权限分配成功', 0);
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('权限分配失败: ' . $e->getMessage(), null, 500);
        }
    }
}
