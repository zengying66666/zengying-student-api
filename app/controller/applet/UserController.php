<?php

declare(strict_types=1);

namespace app\controller\applet;

use app\BaseController;
use app\model\Appuser;
use app\model\StaffArchive;
use app\model\StudentArchive;
use app\model\AppUserRole;
use app\validate\Appuser as AppuserValidate;
use app\validate\AppPermissionAssign;
use think\exception\ValidateException;
use think\facade\Db;

/**
 * 小程序用户管理控制器
 */
class UserController extends BaseController
{
    /**
     * 获取用户列表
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
        if (!empty($params['name'])) {
            $where[] = ['name | phone', 'like', '%' . $params['name'] . '%'];
        }
        if (!empty($params['phone'])) {
            $where[] = ['phone', 'like', '%' . $params['phone'] . '%'];
        }
        if (isset($params['ifUser']) && $params['ifUser'] !== '') {
            $where[] = ['ifUser', '=', $params['ifUser']];
        }

        // 默认只查询未删除的记录
        $where[] = ['isdelete', '=', '0'];

        // 查询用户列表
        $result = Appuser::where($where)
            ->with(['roles'])
            ->order('id', 'desc')
            ->paginate([
                'list_rows' => $limit,
                'page' => $page,
                'query' => $params
            ]);

        // 转换为前端需要的格式
        $list = $result->items();
        foreach ($list as &$item) {
            // 获取学生姓名
            if (!empty($item['stuId'])) {
                $student = StudentArchive::where('id', $item['stuId'])->field('name')->find();
                $item['stuName'] = $student ? $student['name'] : '';
            } else {
                $item['stuName'] = '';
            }

            // 获取教师姓名
            if (!empty($item['teaId'])) {
                $teacher = StaffArchive::where('id', $item['teaId'])->field('name')->find();
                $item['teaName'] = $teacher ? $teacher['name'] : '';
            } else {
                $item['teaName'] = '';
            }
        }

        return $this->success([
            'list' => $list,
            'total' => $result->total()
        ]);
    }

    /**
     * 获取用户详情
     * @param int $id 用户ID
     * @return \think\Response
     */
    public function read($id)
    {
        try {
            // 验证参数
            validate(AppuserValidate::class)
                ->scene('read')
                ->check(['id' => $id]);

            // 查询用户信息
            $user = Appuser::where('id', $id)
                ->where('isdelete', '0')
                ->with(['roles'])
                ->find();

            if (!$user) {
                return $this->error('用户不存在');
            }

            // 获取学生姓名
            if (!empty($user['stuId'])) {
                $student = StudentArchive::where('id', $user['stuId'])->field('name')->find();
                $user['stuName'] = $student ? $student['name'] : '';
            } else {
                $user['stuName'] = '';
            }

            // 获取教师姓名
            if (!empty($user['teaId'])) {
                $teacher = StaffArchive::where('id', $user['teaId'])->field('name')->find();
                $user['teaName'] = $teacher ? $teacher['name'] : '';
            } else {
                $user['teaName'] = '';
            }

            // 提取角色ID列表
            $user['roleIds'] = array_column($user['roles']->toArray(), 'id');

            return $this->success($user);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 添加用户
     * @return \think\Response
     */
    public function save()
    {
        try {
            $data = $this->request->post();

            // 验证参数
            validate(AppuserValidate::class)
                ->scene('save')
                ->check($data);

            // 检查手机号是否已存在
            if (!empty($data['phone'])) {
                $exist = Appuser::where('phone', $data['phone'])
                    ->where('isdelete', '0')
                    ->find();
                if ($exist) {
                    return $this->error('手机号已存在');
                }
            }

            // 开启事务
            Db::startTrans();
            try {
                // 创建用户
                $user = new Appuser;

                // 过滤roleIds字段
                $roleIds = isset($data['roleIds']) ? $data['roleIds'] : [];
                unset($data['roleIds']);

                // 保存用户基本信息
                $user->save($data);

                // 保存用户角色关系
                if (!empty($roleIds)) {
                    $this->saveUserRoles($user->id, $roleIds);
                }

                Db::commit();
                return $this->success(['id' => $user->id], '添加成功');
            } catch (\Exception $e) {
                Db::rollback();
                return $this->error('添加失败：' . $e->getMessage());
            }
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 更新用户
     * @return \think\Response
     */
    public function update()
    {
        try {
            $data = $this->request->put();

            // 验证参数
            validate(AppuserValidate::class)
                ->scene('update')
                ->check($data);

            // 检查用户是否存在
            $user = Appuser::where('id', $data['id'])
                ->where('isdelete', '0')
                ->find();
            if (!$user) {
                return $this->error('用户不存在');
            }

            // 检查手机号是否已存在(排除自身)
            if (!empty($data['phone']) && $data['phone'] != $user['phone']) {
                $exist = Appuser::where('phone', $data['phone'])
                    ->where('isdelete', '0')
                    ->where('id', '<>', $data['id'])
                    ->find();
                if ($exist) {
                    return $this->error('手机号已存在');
                }
            }

            // 开启事务
            Db::startTrans();
            try {
                // 过滤roleIds字段
                $roleIds = isset($data['roleIds']) ? $data['roleIds'] : [];
                unset($data['roleIds']);

                // 更新用户基本信息
                $user->save($data);

                // 更新用户角色关系
                $this->saveUserRoles($user->id, $roleIds);

                Db::commit();
                return $this->success(null, '更新成功');
            } catch (\Exception $e) {
                Db::rollback();
                return $this->error('更新失败：' . $e->getMessage());
            }
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 删除用户
     * @param int $id 用户ID
     * @return \think\Response
     */
    public function delete($id)
    {
        try {
            // 验证参数
            validate(AppuserValidate::class)
                ->scene('delete')
                ->check(['id' => $id]);

            // 检查用户是否存在
            $user = Appuser::where('id', $id)
                ->where('isdelete', '0')
                ->find();
            if (!$user) {
                return $this->error('用户不存在');
            }

            // 开启事务
            Db::startTrans();
            try {
                // 标记删除
                $user->isdelete = '1';
                $user->save();

                // 删除用户角色关系
                AppUserRole::where('appuser_id', $id)->delete();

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
     * 获取用户角色
     * @param int $userId 用户ID
     * @return \think\Response
     */
    public function getUserRoles($userId)
    {
        try {
            // 验证参数
            validate(AppPermissionAssign::class)
                ->scene('assignRoles')
                ->check(['userId' => $userId]);

            // 检查用户是否存在
            $user = Appuser::where('id', $userId)
                ->where('isdelete', '0')
                ->find();
            if (!$user) {
                return $this->error('用户不存在');
            }

            // 获取用户角色
            $roles = Appuser::where('id', $userId)
                ->with(['roles'])
                ->find()
                ->roles;

            return $this->success($roles);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 分配用户角色
     * @return \think\Response
     */
    public function assignRoles()
    {
        try {
            $data = $this->request->post();

            // 验证参数
            validate(AppPermissionAssign::class)
                ->scene('assignRoles')
                ->check($data);

            // 检查用户是否存在
            $user = Appuser::where('id', $data['userId'])
                ->where('isdelete', '0')
                ->find();
            if (!$user) {
                return $this->error('用户不存在');
            }

            // 开启事务
            Db::startTrans();
            try {
                // 保存用户角色关系
                $this->saveUserRoles($data['userId'], $data['roleIds']);

                Db::commit();
                return $this->success(null, '分配角色成功');
            } catch (\Exception $e) {
                Db::rollback();
                return $this->error('分配角色失败：' . $e->getMessage());
            }
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 搜索学生列表
     * 用于前端创建家长账号时关联学生
     * @return \think\Response
     */
    public function getStudentList()
    {
        // 获取搜索参数
        $params = $this->request->get();
        $keywords = isset($params['keywords']) ? trim($params['keywords']) : '';

        // 构建查询条件
        $where = [];
        if (!empty($keywords)) {
            $where[] = ['name', 'like', '%' . $keywords . '%'];
        }

        try {
            // 只查询学生表的基本信息
            $result = StudentArchive::where($where)
                ->field('id, name, id_number')
                ->limit(20) // 限制返回数量
                ->order('id', 'desc')
                ->select();

            // 格式化返回结果
            $list = [];
            foreach ($result as $item) {
                // 处理身份证号，只显示前6位和后4位
                $idNumber = '';
                if (!empty($item['id_number'])) {
                    $length = strlen($item['id_number']);
                    if ($length >= 10) {
                        $idNumber = substr($item['id_number'], 0, 6) . '****' . substr($item['id_number'], -4);
                    } else {
                        $idNumber = substr($item['id_number'], 0, 3) . '****';
                    }
                }

                $list[] = [
                    'id' => $item['id'],
                    'name' => $item['name'],
                    'id_number_masked' => $idNumber,
                    'display_name' => $item['name'] .
                        ($item['student_no'] ? ' (学号:' . $item['student_no'] . ')' : '') .
                        ($idNumber ? ' (身份证:' . $idNumber . ')' : '')
                ];
            }

            return $this->success($list);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 搜索教师列表
     * 用于前端创建教职工账号时关联教师
     * @return \think\Response
     */
    public function getStaffArchiveList()
    {
        // 获取搜索参数
        $params = $this->request->get();
        $keywords = isset($params['keywords']) ? trim($params['keywords']) : '';

        // 构建查询条件
        $where = [];
        if (!empty($keywords)) {
            $where[] = ['name', 'like', '%' . $keywords . '%'];
        }

        try {
            // 默认只查询在职教师
            $where[] = ['status', '=', StaffArchive::STATUS_WORKING];

            // 只查询教师表的基本信息
            $result = StaffArchive::where($where)
                ->field('id, name, id_number, position')
                ->limit(20) // 限制返回数量
                ->order('id', 'desc')
                ->select();

            // 格式化返回结果
            $list = [];
            foreach ($result as $item) {
                // 处理身份证号，只显示前6位和后4位
                $idNumber = '';
                if (!empty($item['id_number'])) {
                    $length = strlen($item['id_number']);
                    if ($length >= 10) {
                        $idNumber = substr($item['id_number'], 0, 6) . '****' . substr($item['id_number'], -4);
                    } else {
                        $idNumber = substr($item['id_number'], 0, 3) . '****';
                    }
                }

                $list[] = [
                    'id' => $item['id'],
                    'name' => $item['name'],
                    'position' => $item['position'] ?: '',
                    'id_number_masked' => $idNumber,
                    'display_name' => $item['name'] .
                        ($item['position'] ? ' (' . $item['position'] . ')' : '') .
                        ($item['staff_no'] ? ' (工号:' . $item['staff_no'] . ')' : '') .
                        ($idNumber ? ' (身份证:' . $idNumber . ')' : '')
                ];
            }

            return $this->success($list);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 保存用户角色关系
     * @param int $userId 用户ID
     * @param array $roleIds 角色ID数组
     */
    protected function saveUserRoles($userId, $roleIds)
    {
        // 获取当前用户已有的角色
        $existingRoles = AppUserRole::where('appuser_id', $userId)->column('role_id');

        // 计算需要添加和删除的角色
        $rolesToAdd = array_diff($roleIds, $existingRoles);
        $rolesToRemove = array_diff($existingRoles, $roleIds);

        // 如果没有变化，直接返回
        if (empty($rolesToAdd) && empty($rolesToRemove)) {
            return;
        }

        // 删除需要移除的角色
        if (!empty($rolesToRemove)) {
            AppUserRole::where('appuser_id', $userId)
                ->whereIn('role_id', $rolesToRemove)
                ->delete();
        }

        // 添加新的角色
        if (!empty($rolesToAdd)) {
            $data = [];
            foreach ($rolesToAdd as $roleId) {
                $data[] = [
                    'appuser_id' => $userId,
                    'role_id' => $roleId,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ];
            }

            (new AppUserRole)->saveAll($data);
        }
    }
}
