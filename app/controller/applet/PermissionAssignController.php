<?php

declare(strict_types=1);

namespace app\controller\applet;

use app\BaseController;
use app\model\AppRole;
use app\model\AppPermissionItem;
use app\model\AppRolePermission;
use app\validate\AppPermissionAssign;
use think\exception\ValidateException;
use think\facade\Db;

/**
 * 小程序权限分配控制器
 */
class PermissionAssignController extends BaseController
{
    /**
     * 分配角色权限
     * @return \think\Response
     */
    public function assign()
    {
        try {
            $data = $this->request->post();

            // 验证参数
            validate(AppPermissionAssign::class)
                ->scene('assignPermissions')
                ->check($data);

            // 检查角色是否存在
            $role = AppRole::find($data['role_id']);
            if (!$role) {
                return $this->error('角色不存在');
            }

            // 开启事务
            Db::startTrans();
            try {
                // 删除旧的权限
                AppRolePermission::where('role_id', $data['role_id'])->delete();

                // 添加新的权限
                if (!empty($data['permission_ids'])) {
                    $insertData = [];

                    // 获取有效的权限列表（状态为启用的权限）
                    $validPermissions = AppPermissionItem::where('status', 1)
                        ->whereIn('id', $data['permission_ids'])
                        ->column('permission_code', 'id');

                    foreach ($data['permission_ids'] as $permissionId) {
                        // 只添加有效的权限
                        if (isset($validPermissions[$permissionId])) {
                            $insertData[] = [
                                'role_id' => $data['role_id'],
                                'permission_code' => $validPermissions[$permissionId],
                                'created_at' => date('Y-m-d H:i:s'),
                                'updated_at' => date('Y-m-d H:i:s')
                            ];
                        }
                    }

                    if (!empty($insertData)) {
                        (new AppRolePermission)->saveAll($insertData);
                    }
                }

                Db::commit();
                return $this->success(null, '分配权限成功');
            } catch (\Exception $e) {
                Db::rollback();
                return $this->error('分配权限失败：' . $e->getMessage());
            }
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }
    }
}
