<?php

declare(strict_types=1);

namespace app\controller\staff;

use app\BaseController;
use app\model\Department;
use app\model\TeacherArchive;
use app\validate\TeacherArchiveValidate;
use think\exception\ValidateException;
use think\facade\Request;
use think\facade\Db;
use think\Response;

/**
 * 教师档案控制器
 */
class TeacherArchiveController extends BaseController
{
    /**
     * 获取教师档案列表
     *
     * @return Response
     */
    public function list()
    {
        // 获取请求参数
        $pageNum = Request::param('pageNum/d', 1);
        $pageSize = Request::param('pageSize/d', 10);
        $name = Request::param('name/s', '');
        $idNumber = Request::param('idNumber/s', '');
        $isClassTeacher = Request::param('isClassTeacher/d', null);
        $departmentId = Request::param('departmentId/d', null);

        // 构建查询
        $query = TeacherArchive::alias('t')
            ->leftJoin('department d', 't.department_id = d.id')
            ->field('t.*, d.name as department_name');

        // 应用筛选条件
        if (!empty($name)) {
            $query->where('t.name', 'like', "%{$name}%");
        }
        if (!empty($idNumber)) {
            $query->where('t.id_number', 'like', "%{$idNumber}%");
        }
        if ($isClassTeacher !== null) {
            $query->where('t.is_class_teacher', $isClassTeacher);
        }
        if ($departmentId !== null) {
            $query->where('t.department_id', $departmentId);
        }

        // 执行分页查询
        $list = $query->order('t.id', 'desc')
            ->paginate([
                'list_rows' => $pageSize,
                'page' => $pageNum,
                'var_page' => 'pageNum',
            ])
            ->toArray();

        // 返回结果
        return $this->success([
            'list' => $list['data'],
            'total' => $list['total']
        ]);
    }

    /**
     * 获取教师档案详情
     *
     * @param int $id 教师ID
     * @return Response
     */
    public function read($id)
    {
        // 查询教师档案
        $teacher = TeacherArchive::alias('t')
            ->leftJoin('department d', 't.department_id = d.id')
            ->field('t.*, d.name as department_name')
            ->where('t.id', $id)
            ->find();

        if (!$teacher) {
            return $this->error('教师档案不存在', null, 404);
        }

        // 返回结果
        return $this->success($teacher);
    }

    /**
     * 添加教师档案
     *
     * @return Response
     */
    public function save()
    {
        // 获取请求数据
        $data = $this->getInputData('post');

        // 处理日期字段，将空字符串转为null
        $this->processDateFields($data);

        // 验证数据
        try {
            validate(TeacherArchiveValidate::class)
                ->scene('create')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 开始事务
        Db::startTrans();
        try {
            // 创建教师档案
            $teacher = new TeacherArchive();
            $teacher->save($data);

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success($teacher, '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('添加失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新教师档案
     *
     * @return Response
     */
    public function update()
    {
        // 获取请求数据
        $data = $this->getInputData('put');

        // 处理日期字段，将空字符串转为null
        $this->processDateFields($data);

        // 验证数据
        try {
            validate(TeacherArchiveValidate::class)
                ->scene('update')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查教师是否存在
        $teacher = TeacherArchive::find($data['id']);
        if (!$teacher) {
            return $this->error('教师档案不存在', null, 404);
        }

        // 开始事务
        Db::startTrans();
        try {
            // 更新教师档案
            $teacher->save($data);

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success($teacher, '更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('更新失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 删除教师档案
     *
     * @param int $id 教师ID
     * @return Response
     */
    public function delete($id)
    {
        // 检查教师是否存在
        $teacher = TeacherArchive::find($id);
        if (!$teacher) {
            return $this->error('教师档案不存在', null, 404);
        }

        // 开始事务
        Db::startTrans();
        try {
            // 删除教师档案
            $teacher->delete();

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(null, '删除成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('删除失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 批量删除教师档案
     *
     * @return Response
     */
    public function batchDelete()
    {
        // 获取请求数据
        $data = $this->getInputData('delete');
        $ids = $data['ids'] ?? [];

        if (empty($ids)) {
            return $this->error('请选择要删除的教师档案');
        }

        // 开始事务
        Db::startTrans();
        try {
            // 批量删除教师档案
            TeacherArchive::destroy($ids);

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(null, '批量删除成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('批量删除失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 批量更新教师档案
     *
     * @return Response
     */
    public function batchUpdate()
    {
        // 获取请求数据
        $data = $this->getInputData('put');
        $ids = $data['ids'] ?? [];
        $updateData = $data['updateData'] ?? [];

        if (empty($ids) || empty($updateData)) {
            return $this->error('请选择要更新的教师档案并提供更新数据');
        }

        // 处理日期字段，将空字符串转为null
        $this->processDateFields($updateData);

        // 开始事务
        Db::startTrans();
        try {
            // 批量更新教师档案
            TeacherArchive::whereIn('id', $ids)->update($updateData);

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(null, '批量更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('批量更新失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 导出教师档案
     *
     * @return Response
     */
    public function export()
    {
        // 这里只是示例，实际导出功能需要使用PHPExcel等库处理
        // 获取请求参数
        $name = Request::param('name/s', '');
        $idNumber = Request::param('idNumber/s', '');
        $isClassTeacher = Request::param('isClassTeacher/d', null);
        $departmentId = Request::param('departmentId/d', null);

        // 构建查询
        $query = TeacherArchive::alias('t')
            ->leftJoin('department d', 't.department_id = d.id')
            ->field('t.*, d.name as department_name');

        // 应用筛选条件
        if (!empty($name)) {
            $query->where('t.name', 'like', "%{$name}%");
        }
        if (!empty($idNumber)) {
            $query->where('t.id_number', 'like', "%{$idNumber}%");
        }
        if ($isClassTeacher !== null) {
            $query->where('t.is_class_teacher', $isClassTeacher);
        }
        if ($departmentId !== null) {
            $query->where('t.department_id', $departmentId);
        }

        // 获取数据
        $list = $query->order('t.id', 'desc')->select();

        // 返回结果
        return $this->success($list, '导出成功');
    }

    /**
     * 下载导入模板
     *
     * @return Response
     */
    public function downloadTemplate()
    {
        // 这里只是示例，实际下载模板功能需要使用PHPExcel等库处理
        return $this->success(null, '下载模板成功');
    }

    /**
     * 导入教师档案
     *
     * @return Response
     */
    public function import()
    {
        // 这里只是示例，实际导入功能需要使用PHPExcel等库处理
        $file = Request::file('file');
        if (!$file) {
            return $this->error('请上传文件');
        }

        return $this->success(null, '导入成功');
    }

    /**
     * 获取班主任列表（用于下拉框）
     *
     * @return Response
     */
    // public function getClassTeachers()
    // {
    //     // 查询所有班主任
    //     $teachers = TeacherArchive::where('is_class_teacher', 1)
    //         ->field('id, name')
    //         ->order('id', 'desc')
    //         ->select();

    //     // 转换成前端下拉框需要的label-value格式
    //     $options = [];
    //     foreach ($teachers as $item) {
    //         $options[] = [
    //             'label' => $item['name'],
    //             'value' => $item['id']
    //         ];
    //     }
    //     // 返回结果
    //     return $this->success($options);
    // }

    /**
     * 处理日期字段，将空字符串转为null
     * 
     * @param array &$data 要处理的数据
     * @return void
     */
    private function processDateFields(&$data)
    {
        // 需要处理的日期字段
        $dateFields = [
            'birth_date',
            'graduation_time',
            'entry_time',
            'title_assessment_time',
            'join_party_time',
            'certificate_issuance_time'
        ];

        // 遍历日期字段，将空字符串转为null
        foreach ($dateFields as $field) {
            if (isset($data[$field]) && $data[$field] === '') {
                $data[$field] = null;
            }
        }
    }
}
