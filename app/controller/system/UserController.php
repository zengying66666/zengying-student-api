<?php

declare(strict_types=1);

namespace app\controller\system;

use app\BaseController;
use app\model\SysUser;
use app\model\SysRole;
use app\model\SysUserRole;
use app\validate\UserValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\Request;

/**
 * 用户管理控制器
 */
class UserController extends BaseController
{
    /**
     * 获取用户列表
     *
     * @param Request $request
     * @return \think\Response
     */
    public function list(Request $request)
    {
        // 获取查询参数
        $page = $request->param('pageNum/d', 1);
        $pageSize = $request->param('pageSize/d', 10);
        $keyword = $request->param('keywords', '');
        $status = $request->param('status', '');
        $departmentId = $request->param('departmentId/d', '');
        $roleId = $request->param('roleId/d', '');
        $isMiddleLeader = $request->param('isMiddleLeader', '');
        // 构建查询条件
        $where = [];
        if (!empty($keyword)) {
            $where[] = ['username|realname|mobile|email', 'like', "%{$keyword}%"];
        }
        if ($status !== '') {
            $where[] = ['status', '=', $status];
        }
        if (!empty($departmentId)) {
            $where[] = ['department_id', '=', $departmentId];
        }
        if ($isMiddleLeader !== '') {
            $where[] = ['is_middle_leader', '=', $isMiddleLeader];
        }

        // 基础查询构造器
        $query = SysUser::where($where)->withoutField('password');

        // 如果有角色ID筛选，添加角色关联查询
        if (!empty($roleId)) {
            $query = $query->whereExists(function ($query) use ($roleId) {
                $query->table('sys_user_role')
                    ->whereColumn('sys_user_role.user_id', 'sys_user.id')
                    ->where('sys_user_role.role_id', $roleId);
            });
        }

        // 查询用户列表
        $list = $query->order('id', 'desc')
            ->paginate([
                'list_rows' => $pageSize,
                'page' => $page,
                'var_page' => 'page',
            ]);

        // 获取用户列表项
        $items = $list->items();

        // 查询每个用户的角色信息
        $userIds = array_column($items, 'id');

        // 获取用户角色关联数据
        $userRoles = SysUserRole::where('user_id', 'in', $userIds)
            ->select()
            ->toArray();

        // 获取所有角色信息
        $roles = SysRole::where('status', 1)
            ->column('name,role_key', 'id');

        // 构建用户角色映射
        $userRoleMap = [];
        foreach ($userRoles as $ur) {
            if (!isset($userRoleMap[$ur['user_id']])) {
                $userRoleMap[$ur['user_id']] = [];
            }
            if (isset($roles[$ur['role_id']])) {
                $userRoleMap[$ur['user_id']][] = $roles[$ur['role_id']];
            }
        }

        // 获取部门ID列表
        $departmentIds = array_column($items, 'department_id');
        $departmentIds = array_filter($departmentIds); // 过滤空值

        // 获取部门信息
        $departments = [];
        if (!empty($departmentIds)) {
            $departments = \app\model\Department::whereIn('id', $departmentIds)
                ->column('name', 'id');
        }

        // 将角色信息和部门信息添加到用户数据中
        foreach ($items as &$user) {
            $user['roles'] = $userRoleMap[$user['id']] ?? [];
            $user['department_name'] = $departments[$user['department_id']] ?? '';
        }

        // 使用成功响应方法，自动转换字段为驼峰命名
        return $this->success([
            'list' => $items,
            'total' => $list->total(),
            'page' => $list->currentPage(),
            'pageSize' => $list->listRows(),
        ]);
    }

    /**
     * 获取用户详情
     *
     * @param Request $request
     * @param int $id
     * @return \think\Response
     */
    public function read(Request $request, $id)
    {
        $user = SysUser::withoutField('password')->find($id);
        if (!$user) {
            return $this->error('用户不存在', null, 404);
        }

        $roleIds = $user->getRoleIds();
        $roleInfo = $user->getRoleInfo();

        // 获取部门名称
        $departmentName = '';
        if (!empty($user->department_id)) {
            $departmentName = \app\model\Department::where('id', $user->department_id)
                ->value('name') ?: '';
        }

        $userData = $user->toArray();
        $userData['roleIds'] = $roleIds;
        $userData['roles'] = $roleInfo;
        $userData['department_name'] = $departmentName;

        // 使用成功响应方法，自动转换字段为驼峰命名
        return $this->success($userData);
    }

    /**
     * 新增用户
     *
     * @param Request $request
     * @return \think\Response
     */
    public function save(Request $request)
    {
        // 获取请求参数并转换字段命名
        $data = $this->getInputData('post');

        // 验证数据
        try {
            validate(UserValidate::class)->scene('create')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage(), null, 400);
        }

        // 如果提供了身份证号和真实姓名，需要验证与教职工表的匹配情况
        if (!empty($data['id_card']) && !empty($data['realname'])) {
            $staffResult = $this->validateStaffIdCard($data['realname'], $data['id_card']);
            if ($staffResult !== true) {
                return $this->error($staffResult);
            }
        }

        Db::startTrans();
        try {
            // 获取部门名称
            $departmentName = '';
            if (!empty($data['department_id'])) {
                $departmentName = \app\model\Department::where('id', $data['department_id'])
                    ->value('name') ?: '';
            }

            // 创建用户
            $user = new SysUser();
            $user->save([
                'username' => $data['username'],
                'password' => $data['password'],
                'realname' => $data['realname'] ?? '',
                'email' => $data['email'] ?? '',
                'mobile' => $data['mobile'] ?? '',
                'status' => $data['status'] ?? 1,
                'department_id' => $data['department_id'] ?? 0,
                'department_name' => $departmentName,
                'position' => $data['position'] ?? '',
                'remark' => $data['remark'] ?? '',
                'is_middle_leader' => $data['is_middle_leader'] ?? 0,
                'id_card' => $data['id_card'] ?? '',
            ]);

            // 分配角色
            if (!empty($data['role_ids']) && is_array($data['role_ids'])) {
                $roleData = [];
                foreach ($data['role_ids'] as $roleId) {
                    $roleData[] = [
                        'user_id' => $user->id,
                        'role_id' => $roleId
                    ];
                }
                (new SysUserRole())->saveAll($roleData);
            }

            Db::commit();
            return $this->success(['id' => $user->id], '用户创建成功');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('用户创建失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 验证用户身份证与教职工表的匹配情况
     *
     * @param string $realname 真实姓名
     * @param string $idCard 身份证号
     * @return bool|string 验证通过返回true，否则返回错误信息
     */
    private function validateStaffIdCard($realname, $idCard)
    {
        // 根据真实姓名查询教职工信息
        $staffs = \app\model\StaffArchive::where('name', $realname)
            ->select()
            ->toArray();

        // 如果没有找到对应姓名的教职工
        if (empty($staffs)) {
            return '未找到对应姓名的教职工信息';
        }

        // 如果存在多个同名教职工
        if (count($staffs) > 1) {
            // 检查是否有匹配的身份证号
            $matched = false;
            foreach ($staffs as $staff) {
                if ($staff['id_number'] === $idCard) {
                    $matched = true;
                    break;
                }
            }

            if (!$matched) {
                return '存在多个同名教职工，请确认身份证号是否正确';
            }

            return true;
        }

        // 只有一个对应姓名的教职工，检查身份证号是否匹配
        $staff = $staffs[0];
        if ($staff['id_number'] !== $idCard) {
            return '身份证号与教职工信息不匹配';
        }

        return true;
    }

    /**
     * 更新用户
     *
     * @param Request $request
     * @return \think\Response
     */
    public function update(Request $request)
    {
        // 获取请求参数并转换字段命名
        $data = $this->getInputData('put');

        // 验证参数
        if (empty($data['id'])) {
            return $this->error('用户ID不能为空', null, 400);
        }

        // 检查用户是否存在
        $user = SysUser::find($data['id']);
        if (!$user) {
            return $this->error('用户不存在', null, 404);
        }

        // 验证数据
        try {
            validate(UserValidate::class)->scene('update')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage(), null, 400);
        }

        // 如果提供了身份证号和真实姓名，需要验证与教职工表的匹配情况
        $realname = $data['realname'] ?? $user->realname;
        $idCard = $data['id_card'] ?? $user->id_card;

        if (!empty($idCard) && !empty($realname)) {
            $staffResult = $this->validateStaffIdCard($realname, $idCard);
            if ($staffResult !== true) {
                return $this->error($staffResult);
            }
        }

        Db::startTrans();
        try {
            // 获取部门名称
            $departmentName = '';
            if (!empty($data['department_id'])) {
                $departmentName = \app\model\Department::where('id', $data['department_id'])
                    ->value('name') ?: '';
            }

            // 更新用户信息
            $user->save([
                'realname' => $data['realname'] ?? $user->realname,
                'email' => $data['email'] ?? $user->email,
                'mobile' => $data['mobile'] ?? $user->mobile,
                'status' => $data['status'] ?? $user->status,
                'department_id' => $data['department_id'] ?? $user->department_id,
                'department_name' => $departmentName ?: ($user->department_name ?? ''),
                'position' => $data['position'] ?? $user->position,
                'remark' => $data['remark'] ?? $user->remark,
                'is_middle_leader' => $data['is_middle_leader'] ?? $user->is_middle_leader ?? 0,
                'id_card' => $data['id_card'] ?? $user->id_card,
            ]);

            // 更新角色
            if (isset($data['role_ids']) && is_array($data['role_ids'])) {
                // 删除旧角色
                SysUserRole::where('user_id', $user->id)->delete();

                // 添加新角色
                $roleData = [];
                foreach ($data['role_ids'] as $roleId) {
                    $roleData[] = [
                        'user_id' => $user->id,
                        'role_id' => $roleId
                    ];
                }

                if (!empty($roleData)) {
                    (new SysUserRole())->saveAll($roleData);
                }
            }

            Db::commit();
            return $this->success(null, '用户更新成功');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('用户更新失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 删除用户
     *
     * @param Request $request
     * @param int $id
     * @return \think\Response
     */
    public function delete(Request $request, $id)
    {
        if (!$id) {
            return $this->error('用户ID不能为空', null, 400);
        }

        Db::startTrans();
        try {
            // 删除用户
            SysUser::destroy($id);

            // 删除用户角色关联
            SysUserRole::where('user_id', $id)->delete();

            Db::commit();
            return $this->success(null, '用户删除成功');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('用户删除失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新用户状态
     *
     * @param Request $request
     * @return \think\Response
     */
    public function updateStatus(Request $request)
    {
        // 获取请求参数并转换字段命名
        $data = $this->getInputData('put');

        if (empty($data['id'])) {
            return $this->error('用户ID不能为空', null, 400);
        }

        if (!in_array($data['status'], [0, 1])) {
            return $this->error('状态值无效', null, 400);
        }

        $user = SysUser::find($data['id']);
        if (!$user) {
            return $this->error('用户不存在', null, 404);
        }

        $user->status = $data['status'];
        $user->save();

        return $this->success(null, '状态更新成功');
    }

    /**
     * 重置用户密码
     *
     * @param Request $request
     * @param int $id
     * @return \think\Response
     */
    public function resetPassword(Request $request, $id)
    {
        $password = "123456";
        // $password = $request->put('password');

        if (empty($password)) {
            return $this->error('密码不能为空', null, 400);
        }

        $user = SysUser::find($id);
        if (!$user) {
            return $this->error('用户不存在', null, 404);
        }

        // 验证密码
        try {
            validate(UserValidate::class)->scene('password')->check(['password' => $password]);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage(), null, 400);
        }

        $user->password = $password;
        $user->save();

        return $this->success(null, '密码重置成功');
    }

    /**
     * 获取用户信息
     *
     * @param Request $request
     * @return \think\Response
     */
    public function info(Request $request)
    {
        $userId = $request->userInfo['uid'];
        $user = SysUser::withoutField('password')->find($userId);

        if (!$user) {
            return $this->error('用户不存在', null, 404);
        }

        return $this->success($user);
    }

    /**
     * 获取用户权限
     *
     * @param Request $request
     * @return \think\Response
     */
    public function permissions(Request $request)
    {
        $userId = $request->userInfo['uid'];

        // 获取用户角色
        $roleIds = SysUserRole::where('user_id', $userId)->column('role_id');

        if (empty($roleIds)) {
            return $this->success([
                'roles' => [],
                'permissions' => []
            ]);
        }

        // 获取角色信息
        $roles = SysRole::whereIn('id', $roleIds)->column('role_key');

        // 获取角色菜单
        $menuIds = Db::name('sys_role_menu')
            ->whereIn('role_id', $roleIds)
            ->column('menu_id');

        // 获取角色权限
        $permissions = Db::name('sys_role_permission')
            ->alias('rp')
            ->join('sys_permission p', 'p.id = rp.permission_id')
            ->whereIn('rp.role_id', $roleIds)
            ->where('p.status', 1)
            ->column('p.code');

        return $this->success([
            'roles' => $roles,
            'permissions' => $permissions,
            'menuIds' => $menuIds
        ]);
    }

    /**
     * 修改密码
     *
     * @param Request $request
     * @return \think\Response
     */
    public function changePassword(Request $request)
    {
        // 获取请求参数并转换字段命名
        $data = $this->getInputData('put');

        // 获取当前用户ID
        $userId = $request->userInfo['uid'];
        if (empty($userId)) {
            return $this->error('用户未登录', null, 401);
        }

        // 验证参数
        if (empty($data['old_password'])) {
            return $this->error('原密码不能为空', null, 400);
        }

        if (empty($data['new_password'])) {
            return $this->error('新密码不能为空', null, 400);
        }

        // 验证新密码的强度
        try {
            validate(UserValidate::class)->scene('password')->check(['password' => $data['new_password']]);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage(), null, 400);
        }

        // 查询用户信息
        $user = SysUser::find($userId);
        if (!$user) {
            return $this->error('用户不存在', null, 404);
        }

        // 验证旧密码是否正确
        if (!$user->verifyPassword($data['old_password'])) {
            return $this->error('原密码不正确', null, 400);
        }

        // 更新密码
        try {
            $user->password = $data['new_password'];
            $user->save();

            return $this->success(null, '密码修改成功');
        } catch (\Exception $e) {
            return $this->error('密码修改失败: ' . $e->getMessage(), null, 500);
        }
    }
}
