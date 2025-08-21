<?php

declare(strict_types=1);

namespace app\controller\teaching;

use app\BaseController;
use app\model\Course;
use app\model\Grade;
use app\model\Major;
use app\validate\Course as CourseValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Request;

/**
 * 课程管理控制器
 */
class CourseController extends BaseController
{
    /**
     * 课程验证器
     * @var CourseValidate
     */
    protected $validate;

    /**
     * 初始化
     */
    protected function initialize()
    {
        parent::initialize();
        $this->validate = new CourseValidate();
    }

    /**
     * 获取课程列表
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
        $nature = Request::param('nature', '', 'intval');
        $semester = Request::param('semester', '', 'trim');
        $status = Request::param('status', '', 'intval');

        // 构建查询
        $query = Course::alias('c')
            ->join('grade g', 'c.grade_id = g.id', 'left')
            ->join('major m', 'c.major_id = m.id', 'left')
            ->field('c.*, g.name as grade_name, m.name as major_name')
            ->order('c.id DESC');

        // 应用筛选条件
        if (!empty($keywords)) {
            $query = $query->where(function ($q) use ($keywords) {
                $q->where('c.name', 'like', "%{$keywords}%")
                    ->whereOr('c.code', 'like', "%{$keywords}%");
            });
        }

        if (!empty($gradeId)) {
            $query = $query->where('c.grade_id', $gradeId);
        }

        if (!empty($majorId)) {
            $query = $query->where('c.major_id', $majorId);
        }

        if ($nature !== '') {
            $query = $query->where('c.nature', $nature);
        }

        if (!empty($semester)) {
            $query = $query->where('c.semester', $semester);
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
                $item['nature_text'] = $item->nature_text;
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
     * 获取课程详情
     *
     * @param int $id 课程ID
     * @return \think\Response
     */
    public function read($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询课程详情
        $course = Course::alias('c')
            ->join('grade g', 'c.grade_id = g.id', 'left')
            ->join('major m', 'c.major_id = m.id', 'left')
            ->field('c.*, g.name as grade_name, m.name as major_name')
            ->where('c.id', $id)
            ->find();

        if (!$course) {
            return $this->error('课程不存在', null, 404);
        }

        // 添加文本显示
        $course['status_text'] = $course->status_text;
        $course['nature_text'] = $course->nature_text;

        // 返回结果
        return $this->success($course);
    }

    /**
     * 新增课程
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

        // 检查专业是否存在
        $major = Major::find($data['major_id']);
        if (!$major) {
            return $this->error('所选专业不存在');
        }

        // 检查课程代码是否已存在
        $exists = Course::where('code', $data['code'])->find();
        if ($exists) {
            return $this->error('课程代码已存在');
        }

        // 开启事务
        Db::startTrans();
        try {
            // 创建课程
            $course = new Course();
            // 默认状态为启用
            if (!isset($data['status'])) {
                $data['status'] = Course::STATUS_ENABLED;
            }
            $course->save($data);

            // 提交事务
            Db::commit();

            return $this->success(['id' => $course->id], '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('添加失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新课程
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

        // 查询课程是否存在
        $course = Course::find($data['id']);
        if (!$course) {
            return $this->error('课程不存在', null, 404);
        }

        // 检查年级是否存在
        $grade = Grade::find($data['grade_id']);
        if (!$grade) {
            return $this->error('所选年级不存在');
        }

        // 检查专业是否存在
        $major = Major::find($data['major_id']);
        if (!$major) {
            return $this->error('所选专业不存在');
        }

        // 如果课程代码变更，检查是否与其他课程冲突
        if ($data['code'] != $course->code) {
            $exists = Course::where('code', $data['code'])->where('id', '<>', $data['id'])->find();
            if ($exists) {
                return $this->error('课程代码已存在', null, 400);
            }
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新课程
            $course->save($data);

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
     * 更新指定课程的状态
     *
     * @param int $id 课程ID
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

        // 查询课程是否存在
        $course = Course::find($id);
        if (!$course) {
            return $this->error('课程不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新课程状态
            $course->status = $data['status'];
            $course->save();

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
     * 删除课程
     *
     * @param int $id 课程ID
     * @return \think\Response
     */
    public function delete($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询课程是否存在
        $course = Course::find($id);
        if (!$course) {
            return $this->error('课程不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 删除课程
            $course->delete();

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
     * 更新课程状态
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

        // 查询课程是否存在
        $course = Course::find($data['id']);
        if (!$course) {
            return $this->error('课程不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新课程状态
            $course->status = $data['status'];
            $course->save();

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
     * 获取课程选项
     * 
     * @return \think\Response
     */
    public function options()
    {
        // 查询所有启用状态的课程
        $courses = Course::where('status', Course::STATUS_ENABLED)
            ->field('id, name')
            ->select();

        // 转换成前端下拉框需要的label-value格式
        $options = [];
        foreach ($courses as $item) {
            $options[] = [
                'label' => $item['name'],
                'value' => $item['id']
            ];
        }

        return $this->success($options);
    }
}
