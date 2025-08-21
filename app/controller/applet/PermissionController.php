<?php

declare(strict_types=1);

namespace app\controller\applet;

use app\BaseController;
use app\model\AppPermissionItem;
use app\model\AppRolePermission;
use app\model\AppRole;
use app\validate\AppPermissionItem as AppPermissionItemValidate;
use think\exception\ValidateException;
use think\facade\Db;

/**
 * 小程序权限管理控制器
 */
class PermissionController extends BaseController
{
    /**
     * 获取权限列表
     * @return \think\Response
     */
    public function list()
    {
        $params = $this->request->get();

        // 分页参数
        $page = isset($params['page']) ? intval($params['page']) : 1;
        $limit = isset($params['limit']) ? intval($params['limit']) : 10;

        // 查询条件
        $where = [];
        if (!empty($params['keywords'])) {
            $where[] = ['permission_name|permission_code', 'like', '%' . $params['keywords'] . '%'];
        }

        // 根据状态筛选
        if (isset($params['status']) && $params['status'] !== '') {
            $where[] = ['status', '=', intval($params['status'])];
        }

        // 查询权限列表
        $result = AppPermissionItem::where($where)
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
     * 获取所有权限(不分页)
     * @return \think\Response
     */
    public function all()
    {
        // 查询所有权限，默认只查询启用的权限
        $params = $this->request->get();
        $where = [];

        // 如果指定了状态参数，则按状态筛选
        if (isset($params['status']) && $params['status'] !== '') {
            $where[] = ['status', '=', intval($params['status'])];
        } else {
            // 默认只查询启用状态的权限
            $where[] = ['status', '=', 1];
        }

        $permissions = AppPermissionItem::where($where)
            ->field('id, permission_code, permission_name, description, status')
            ->order('id', 'desc')
            ->select();

        return $this->success($permissions);
    }

    /**
     * 获取权限详情
     * @param int $id 权限ID
     * @return \think\Response
     */
    public function read($id)
    {
        try {
            // 验证参数
            validate(AppPermissionItemValidate::class)
                ->scene('read')
                ->check(['id' => $id]);

            // 查询权限信息
            $permission = AppPermissionItem::find($id);

            if (!$permission) {
                return $this->error('权限不存在');
            }

            return $this->success($permission);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 添加权限
     * @return \think\Response
     */
    public function save()
    {
        try {
            $data = $this->request->post();

            // 验证参数
            validate(AppPermissionItemValidate::class)
                ->scene('save')
                ->check($data);

            // 检查权限编码是否已存在
            $exist = AppPermissionItem::where('permission_code', $data['permission_code'])->find();
            if ($exist) {
                return $this->error('权限编码已存在');
            }

            // 创建权限
            $permission = new AppPermissionItem;
            $permission->save($data);

            return $this->success(['id' => $permission->id], '添加成功');
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 更新权限
     * @return \think\Response
     */
    public function update()
    {
        try {
            $data = $this->request->put();

            // 验证参数
            validate(AppPermissionItemValidate::class)
                ->scene('update')
                ->check($data);

            // 检查权限是否存在
            $permission = AppPermissionItem::find($data['id']);
            if (!$permission) {
                return $this->error('权限不存在');
            }

            // 更新权限(不允许修改权限编码)
            unset($data['permission_code']);
            $permission->save($data);

            return $this->success(null, '更新成功');
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 删除权限
     * @param int $id 权限ID
     * @return \think\Response
     */
    public function delete($id)
    {
        try {
            // 验证参数
            validate(AppPermissionItemValidate::class)
                ->scene('delete')
                ->check(['id' => $id]);

            // 检查权限是否存在
            $permission = AppPermissionItem::find($id);
            if (!$permission) {
                return $this->error('权限不存在');
            }

            // 检查权限是否被角色使用
            $count = AppRolePermission::where('permission_code', $permission['permission_code'])->count();
            if ($count > 0) {
                return $this->error('该权限已被角色使用，无法删除');
            }

            // 删除权限
            $permission->delete();

            return $this->success(null, '删除成功');
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 更新权限状态
     * @return \think\Response
     */
    public function updateStatus()
    {
        try {
            $data = $this->request->put();

            // 验证参数，使用专门的updateStatus场景
            validate(AppPermissionItemValidate::class)
                ->scene('updateStatus')
                ->check($data);

            // 检查权限是否存在
            $permission = AppPermissionItem::find($data['id']);
            if (!$permission) {
                return $this->error('权限不存在');
            }

            // 更新状态
            $permission->status = isset($data['status']) ? intval($data['status']) : AppPermissionItem::STATUS_ENABLED;
            $permission->save();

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
    public function rolePermissions($roleId)
    {
        try {
            // 检查角色是否存在
            $role = AppRole::find($roleId);
            if (!$role) {
                return $this->error('角色不存在');
            }

            // 获取角色权限编码
            $permissionCodes = AppRolePermission::where('role_id', $roleId)
                ->column('permission_code');

            // 获取权限详情，只获取有效的权限
            $permissions = [];
            if (!empty($permissionCodes)) {
                $permissions = AppPermissionItem::whereIn('permission_code', $permissionCodes)
                    ->where('status', 1) // 只获取启用状态的权限
                    ->field('id, permission_code, permission_name, description, status')
                    ->select();
            }

            return $this->success($permissions);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}
