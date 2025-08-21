<?php

declare(strict_types=1);

namespace app\controller\teaching;

use app\BaseController;
use app\model\ClassModel;
use app\model\Grade;
use app\validate\ClassManagement;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Request;

/**
 * 班级管理控制器
 */
class ClassController extends BaseController
{
    /**
     * 班级验证器
     * @var ClassManagement
     */
    protected $validate;

    /**
     * 初始化
     */
    protected function initialize()
    {
        parent::initialize();
        $this->validate = new ClassManagement();
    }

    /**
     * 获取班级选项列表
     * 
     * @return \think\Response
     */
    public function options()
    {
        // 获取get请求参数
        $include_teacher = Request::param('include_teacher', false, 'boolval');
        // 查询所有启用状态的班级
        $classes = ClassModel::where('status', ClassModel::STATUS_ENABLED)
            ->field('id, name, grade_id, major_id, head_teacher_name, head_teacher_id, counselor_name, counselor_id')
            ->select();

        // 转换成前端下拉框需要的格式
        $options = [];
        if ($include_teacher) {
            foreach ($classes as $item) {
                $options[] = [
                    'value' => $item['id'],
                    'label' => $item['name'],
                    'gradeId' => $item['grade_id'],
                    'majorId' => $item['major_id'],
                    'head_teacher_name' => $item['head_teacher_name'],
                    'head_teacher_id' => $item['head_teacher_id'],
                    'counselor_name' => $item['counselor_name'],
                    'counselor_id' => $item['counselor_id'],
                ];
            }
        } else {
            foreach ($classes as $item) {
                $options[] = [
                    'value' => $item['id'],
                    'label' => $item['name'],
                    'gradeId' => $item['grade_id'],
                    'majorId' => $item['major_id'],
                ];
            }
        }

        return $this->success($options);
    }

    /**
     * 获取班级列表
     *
     * @return \think\Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('pageNum', 1, 'intval');
        $pageSize = Request::param('pageSize', 10, 'intval');
        $keywords = Request::param('keywords', '', 'trim');
        $gradeId = Request::param('gradeId', '', 'intval');
        $majorId = Request::param('majorId', '', 'intval');
        $collegeId = Request::param('collegeId', '', 'intval');
        $status = Request::param('status', '', 'intval');

        // 构建查询
        $query = ClassModel::alias('c')
            ->join('grade g', 'c.grade_id = g.id', 'left')
            ->join('major m', 'c.major_id = m.id', 'left')
            ->field('c.*, g.name as grade_name, m.name as major_name')
            ->order('c.id DESC');

        // 应用筛选条件
        if (!empty($keywords)) {
            $query = $query->where('c.name', 'like', "%{$keywords}%");
        }

        if (!empty($gradeId)) {
            $query = $query->where('c.grade_id', $gradeId);
        }

        if (!empty($majorId)) {
            $query = $query->where('c.major_id', $majorId);
        }

        if (!empty($collegeId)) {
            $query = $query->where('c.college_id', $collegeId);
        }

        if ($status !== '') {
            $query = $query->where('c.status', $status);
        }

        // 获取总记录数
        $total = $query->count();

        // 获取分页数据
        $list = $query->page($page, $pageSize)
            ->select()
            ->each(function ($item) {
                $item['status_text'] = $item->status_text;
                return $item;
            })
            ->toArray();

        // 返回结果
        return $this->success([
            'list' => $list,
            'total' => $total
        ]);
    }

    /**
     * 获取班级详情
     *
     * @param int $id 班级ID
     * @return \think\Response
     */
    public function read($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询班级详情
        $class = ClassModel::alias('c')
            ->join('grade g', 'c.grade_id = g.id', 'left')
            ->join('major m', 'c.major_id = m.id', 'left')
            ->field('c.*, g.name as grade_name, m.name as major_name')
            ->where('c.id', $id)
            ->find();

        if (!$class) {
            return $this->error('班级不存在', null, 404);
        }

        // 添加状态文本
        $class['status_text'] = $class->status_text;

        // 返回结果
        return $this->success($class);
    }

    /**
     * 新增班级
     *
     * @return \think\Response
     */
    public function save()
    {
        // 获取请求参数并自动转换字段名
        $data = $this->getInputData('post');

        try {
            // 验证数据
            $this->validate->scene('save')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查年级是否存在
        $grade = Grade::find($data['grade_id']);
        if (!$grade) {
            return $this->error('所选年级不存在');
        }

        // 开启事务
        Db::startTrans();
        try {
            // 创建班级
            $class = new ClassModel();
            $class->save($data);

            // 提交事务
            Db::commit();

            return $this->success(['id' => $class->id], '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('添加失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新班级
     *
     * @return \think\Response
     */
    public function update()
    {
        // 获取请求参数并自动转换字段名
        $data = $this->getInputData('put');

        try {
            // 验证数据
            $this->validate->scene('update')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询班级是否存在
        $class = ClassModel::find($data['id']);
        if (!$class) {
            return $this->error('班级不存在', null, 404);
        }

        // 检查年级是否存在
        $grade = Grade::find($data['grade_id']);
        if (!$grade) {
            return $this->error('所选年级不存在');
        }

        // 如果名称变更，检查是否存在重名
        if ($data['name'] != $class->name) {
            $exists = ClassModel::where('name', $data['name'])->where('id', '<>', $data['id'])->find();
            if ($exists) {
                return $this->error('班级名称已存在', null, 400);
            }
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新班级
            $class->save($data);

            // 提交事务
            Db::commit();

            return $this->success(['success' => true], '更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('更新失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新指定班级的状态
     *
     * @param int $id 班级ID
     * @return \think\Response
     */
    public function updateStatusById($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 获取请求参数
        $data = $this->getInputData('put');

        if (!isset($data['status']) || !in_array($data['status'], [0, 1])) {
            return $this->error('状态参数错误');
        }

        // 查询班级是否存在
        $class = ClassModel::find($id);
        if (!$class) {
            return $this->error('班级不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新班级状态
            $class->status = $data['status'];
            $class->save();

            // 提交事务
            Db::commit();

            return $this->success(['success' => true], '状态更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('状态更新失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 删除班级
     *
     * @param int $id 班级ID
     * @return \think\Response
     */
    public function delete($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询班级是否存在
        $class = ClassModel::find($id);
        if (!$class) {
            return $this->error('班级不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 删除班级
            $class->delete();

            // 提交事务
            Db::commit();

            return $this->success(['success' => true], '删除成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('删除失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新班级状态
     *
     * @return \think\Response
     */
    public function updateStatus()
    {
        // 获取请求参数并自动转换字段名
        $data = $this->getInputData('put');

        try {
            // 验证数据
            $this->validate->scene('updateStatus')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询班级是否存在
        $class = ClassModel::find($data['id']);
        if (!$class) {
            return $this->error('班级不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新班级状态
            $class->status = $data['status'];
            $class->save();

            // 提交事务
            Db::commit();

            return $this->success(['success' => true], '状态更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('状态更新失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新班级学生数量
     *
     * @param int|array $classIds 班级ID或班级ID数组
     * @return bool 是否更新成功
     */
    public function updateStudentCount($classIds)
    {
        // 如果传入的是单个ID，转换为数组
        if (!is_array($classIds)) {
            $classIds = [$classIds];
        }

        // 过滤掉非法的ID
        $classIds = array_filter($classIds, function ($id) {
            return !empty($id) && is_numeric($id);
        });

        if (empty($classIds)) {
            return false;
        }

        // 开启事务
        Db::startTrans();
        try {
            foreach ($classIds as $classId) {
                // 查询该班级的学生人数
                $count = Db::name('student_archive')
                    ->where('class_id', $classId)
                    ->where('student_status', 1) // 使用student_status字段判断在校学生
                    ->count();

                // 更新班级表的学生数量
                Db::name('class')
                    ->where('id', $classId)
                    ->update(['student_count' => $count]);
            }

            // 提交事务
            Db::commit();
            return true;
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            // 记录错误日志
            \think\facade\Log::error('更新班级学生数量失败：' . $e->getMessage());
            return false;
        }
    }

    /**
     * 初始化所有班级的学生数量
     *
     * @return \think\Response
     */
    public function initializeStudentCount()
    {
        // 开启事务
        Db::startTrans();
        try {
            // 获取所有班级ID
            $classIds = Db::name('class')->column('id');

            // 更新每个班级的学生数量
            foreach ($classIds as $classId) {
                // 查询该班级的学生人数
                $count = Db::name('student_archive')
                    ->where('class_id', $classId)
                    ->where('student_status', 1) // 使用student_status字段判断在校学生
                    ->count();

                // 更新班级表的学生数量
                Db::name('class')
                    ->where('id', $classId)
                    ->update(['student_count' => $count]);
            }

            // 提交事务
            Db::commit();
            return $this->success(['success' => true], '所有班级学生数量已成功初始化');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            // 记录错误日志
            \think\facade\Log::error('初始化班级学生数量失败：' . $e->getMessage());
            return $this->error('初始化班级学生数量失败：' . $e->getMessage(), null, 500);
        }
    }
}
