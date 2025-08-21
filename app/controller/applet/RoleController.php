<?php

declare(strict_types=1);

namespace app\controller\applet;

use app\BaseController;
use app\model\AppRole;
use app\model\AppPermissionItem;
use app\model\AppRolePermission;
use app\validate\AppRole as AppRoleValidate;
use think\exception\ValidateException;
use think\facade\Db;

/**
 * 小程序角色管理控制器
 */
class RoleController extends BaseController
{
    /**
     * 获取角色列表
     * @return \think\Response
     */
    public function list()
    {
        $params = $this->request->get();

        // 分页参数
        $page = isset($params['pageNum']) ? intval($params['pageNum']) : 1;
        $limit = isset($params['pageSize']) ? intval($params['pageSize']) : 10;

        // 查询条件
        $where = [];
        if (!empty($params['keywords'])) {
            $where[] = ['role_name', 'like', '%' . $params['keywords'] . '%'];
        }
        if (isset($params['status']) && $params['status'] !== '') {
            $where[] = ['status', '=', $params['status']];
        }

        // 查询角色列表
        $result = AppRole::where($where)
            ->order('id', 'desc')
            ->paginate([
                'list_rows' => $limit,
                'page' => $page,
                'query' => $params
            ]);

        return $this->success([
            'list' => $result->items(),
            'total' => $result->total()
        ]);
    }

    /**
     * 获取所有角色(不分页)
     * @return \think\Response
     */
    public function listAll()
    {
        // 查询所有启用的角色
        $roles = AppRole::where('status', AppRole::STATUS_ENABLED)
            ->field('id, role_name, description')
            ->order('id', 'desc')
            ->select();

        return $this->success($roles);
    }

    /**
     * 获取角色详情
     * @param int $id 角色ID
     * @return \think\Response
     */
    public function read($id)
    {
        try {
            // 验证参数
            validate(AppRoleValidate::class)
                ->scene('read')
                ->check(['id' => $id]);

            // 查询角色信息
            $role = AppRole::find($id);

            if (!$role) {
                return $this->error('角色不存在');
            }

            return $this->success($role);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 添加角色
     * @return \think\Response
     */
    public function save()
    {
        try {
            $data = $this->request->post();

            // 验证参数
            validate(AppRoleValidate::class)
                ->scene('save')
                ->check($data);

            // 检查角色名称是否已存在
            $exist = AppRole::where('role_name', $data['role_name'])->find();
            if ($exist) {
                return $this->error('角色名称已存在');
            }

            // 创建角色
            $role = new AppRole;
            $role->save($data);

            return $this->success(['id' => $role->id], '添加成功');
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 更新角色
     * @return \think\Response
     */
    public function update()
    {
        try {
            $data = $this->request->put();

            // 验证参数
            validate(AppRoleValidate::class)
                ->scene('update')
                ->check($data);

            // 检查角色是否存在
            $role = AppRole::find($data['id']);
            if (!$role) {
                return $this->error('角色不存在');
            }

            // 检查角色名称是否已存在(排除自身)
            if ($data['role_name'] != $role['role_name']) {
                $exist = AppRole::where('role_name', $data['role_name'])
                    ->where('id', '<>', $data['id'])
                    ->find();
                if ($exist) {
                    return $this->error('角色名称已存在');
                }
            }

            // 更新角色
            $role->save($data);

            return $this->success(null, '更新成功');
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 删除角色
     * @param int $id 角色ID
     * @return \think\Response
     */
    public function delete($id)
    {
        try {
            // 验证参数
            validate(AppRoleValidate::class)
                ->scene('delete')
                ->check(['id' => $id]);

            // 检查角色是否存在
            $role = AppRole::find($id);
            if (!$role) {
                return $this->error('角色不存在');
            }

            // 开启事务
            Db::startTrans();
            try {
                // 删除角色
                $role->delete();

                // 删除角色权限关系
                AppRolePermission::where('role_id', $id)->delete();

                Db::commit();
                return $this->success(null, '删除成功');
            } catch (\Exception $e) {
                Db::rollback();
                return $this->error('删除失败：' . $e->getMessage());
            }
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 更新角色状态
     * @return \think\Response
     */
    public function updateStatus()
    {
        try {
            $data = $this->request->put();

            // 验证参数
            validate(AppRoleValidate::class)
                ->scene('updateStatus')
                ->check($data);

            // 检查角色是否存在
            $role = AppRole::find($data['id']);
            if (!$role) {
                return $this->error('角色不存在');
            }

            // 更新状态
            $role->status = $data['status'];
            $role->save();

            return $this->success(null, '更新状态成功');
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 获取角色权限
     * @param int $roleId 角色ID
     * @return \think\Response
     */
    public function permissions($roleId)
    {
        try {
            // 验证参数
            validate(AppRoleValidate::class)
                ->scene('read')
                ->check(['id' => $roleId]);

            // 检查角色是否存在
            $role = AppRole::find($roleId);
            if (!$role) {
                return $this->error('角色不存在');
            }

            // 获取角色权限
            $permissions = AppRolePermission::where('role_id', $roleId)
                ->column('permission_code');

            return $this->success($permissions);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 分配角色权限
     * @return \think\Response
     */
    public function assignPermissions()
    {
        try {
            $data = $this->request->put();

            // 验证参数
            validate(AppRoleValidate::class)
                ->scene('assignPermissions')
                ->check($data);

            // 检查角色是否存在
            $role = AppRole::find($data['roleId']);
            if (!$role) {
                return $this->error('角色不存在');
            }

            // 开启事务
            Db::startTrans();
            try {
                // 删除旧的权限
                AppRolePermission::where('role_id', $data['roleId'])->delete();

                // 添加新的权限
                if (!empty($data['permissionIds'])) {
                    $insertData = [];
                    foreach ($data['permissionIds'] as $permissionCode) {
                        // 检查权限编码是否存在
                        $permission = AppPermissionItem::where('permission_code', $permissionCode)->find();
                        if ($permission) {
                            $insertData[] = [
                                'role_id' => $data['roleId'],
                                'permission_code' => $permissionCode,
                                'created_at' => date('Y-m-d H:i:s')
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
