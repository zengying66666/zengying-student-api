<?php

declare(strict_types=1);

namespace app\controller\apppermission;

use app\BaseController;
use app\model\AppPermission;
use app\model\StaffArchive;
use app\validate\AppPermission as AppPermissionValidate;
use think\exception\ValidateException;
use think\facade\Db;

/**
 * 小程序权限管理控制器
 */
class AppPermissionController extends BaseController
{
    /**
     * 获取教师列表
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
        if (!empty($params['name'])) {
            $where[] = ['name', 'like', '%' . $params['name'] . '%'];
        }
        if (!empty($params['department'])) {
            $where[] = ['department_id', '=', $params['department']];
        }

        // 默认只获取教师类型的人员
        $where[] = ['staff_type', '=', StaffArchive::TYPE_TEACHER];
        $where[] = ['status', '=', StaffArchive::STATUS_WORKING];

        // 查询教师列表
        $result = StaffArchive::where($where)
            ->with(['department' => function ($query) {
                $query->field('id, name');
            }])
            ->field('id, name, gender, phone, department_id, staff_type, status, position')
            ->order('id', 'desc')
            ->paginate([
                'list_rows' => $limit,
                'page' => $page,
                'query' => $params
            ]);

        // 转换为前端需要的格式
        $list = $result->items();
        foreach ($list as &$item) {
            $item['gender_text'] = StaffArchive::$genderTextMap[$item['gender']] ?? '未知';
            $item['staff_type_text'] = StaffArchive::$staffTypeTextMap[$item['staff_type']] ?? '未知';
            $item['status_text'] = StaffArchive::$statusTextMap[$item['status']] ?? '未知';
            $item['department_name'] = $item->department ? $item->department->name : '';

            // 移除关联模型
            unset($item['department']);
        }

        return $this->success([
            'list' => $list,
            'total' => $result->total()
        ]);
    }

    /**
     * 获取教师权限
     * @param int $staff_archive_id 教师ID
     * @return \think\Response
     */
    public function read($staff_archive_id)
    {
        try {
            // 验证参数
            validate(AppPermissionValidate::class)
                ->scene('read')
                ->check(['staff_archive_id' => $staff_archive_id]);

            // 查询教师权限
            $permission = AppPermission::where('staff_archive_id', $staff_archive_id)->find();

            if (!$permission) {
                return $this->success(null); // 没有权限配置时返回null
            }

            return $this->success($permission);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 创建教师权限
     * @return \think\Response
     */
    public function create()
    {
        try {
            $data = $this->request->post();

            // 验证参数
            validate(AppPermissionValidate::class)
                ->scene('create')
                ->check($data);

            // 检查教师是否存在
            $teacher = StaffArchive::where('id', $data['staff_archive_id'])->find();
            if (!$teacher) {
                return $this->error('教师不存在');
            }

            // 检查是否已经有权限配置
            $existPermission = AppPermission::where('staff_archive_id', $data['staff_archive_id'])->find();
            if ($existPermission) {
                return $this->error('该教师已有权限配置，请使用更新接口');
            }

            // 创建权限配置
            Db::startTrans();
            try {
                $permission = new AppPermission;
                $permission->save($data);
                Db::commit();
                return $this->success(null, '创建成功');
            } catch (\Exception $e) {
                Db::rollback();
                return $this->error('创建失败：' . $e->getMessage());
            }
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 更新教师权限
     * @return \think\Response
     */
    public function update()
    {
        try {
            $data = $this->request->post();

            // 验证参数
            validate(AppPermissionValidate::class)
                ->scene('update')
                ->check($data);

            // 检查权限是否存在
            $permission = AppPermission::where('id', $data['id'])->find();
            if (!$permission) {
                return $this->error('权限记录不存在');
            }

            // 更新权限配置
            Db::startTrans();
            try {
                $permission->save($data);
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
     * 删除教师权限
     * @param int $id 权限ID
     * @return \think\Response
     */
    public function delete($id)
    {
        try {
            // 验证参数
            validate(AppPermissionValidate::class)
                ->scene('delete')
                ->check(['id' => $id]);

            // 检查权限是否存在
            $permission = AppPermission::where('id', $id)->find();
            if (!$permission) {
                return $this->error('权限记录不存在');
            }

            // 删除权限配置
            Db::startTrans();
            try {
                $permission->delete();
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
}
