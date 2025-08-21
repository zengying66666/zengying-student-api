<?php

declare(strict_types=1);

namespace app\controller\teaching;

use app\BaseController;
use app\model\Course;
use app\model\DailyCourse;
use app\model\Schedule;
use app\model\ClassModel as SchoolClass;
use app\model\StaffArchive;
use app\validate\Schedule as ScheduleValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Request;

/**
 * 课程表管理控制器
 */
class ScheduleController extends BaseController
{
    /**
     * 课程表验证器
     * @var ScheduleValidate
     */
    protected $validate;

    /**
     * 初始化
     */
    protected function initialize()
    {
        parent::initialize();
        $this->validate = new ScheduleValidate();
    }

    /**
     * 获取课程表列表
     *
     * @return \think\Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('pageNum', 1, 'intval');
        $pageSize = Request::param('pageSize', 10, 'intval');
        $gradeId = Request::param('gradeId', '', 'intval');
        $startDate = Request::param('startDate', '', 'trim');
        $endDate = Request::param('endDate', '', 'trim');
        $classId = Request::param('classId', '', 'intval');
        $courseId = Request::param('courseId', '', 'intval');
        $teacherId = Request::param('teacherId', '', 'intval');

        // 构建查询
        $query = Schedule::alias('s')
            ->join('class sc', 's.class_id = sc.id', 'left')
            ->join('daily_course dc', 's.daily_course_id = dc.id', 'left')
            ->join('course c', 's.course_id = c.id', 'left')
            ->join('staff_archive t', 's.teacher_id = t.id', 'left')
            ->field('s.*, sc.name as class_name, dc.name as daily_course_name, c.name as course_name, t.name as teacher_name')
            ->order('s.date DESC, dc.sort ASC, s.class_id ASC');

        // 应用筛选条件
        if (!empty($gradeId)) {
            $query = $query->where('sc.grade_id', $gradeId);
        }

        if (!empty($startDate) && !empty($endDate)) {
            $query = $query->whereBetweenTime('s.date', $startDate, $endDate);
        }

        if (!empty($classId)) {
            $query = $query->where('s.class_id', $classId);
        }

        if (!empty($courseId)) {
            $query = $query->where('s.course_id', $courseId);
        }

        if (!empty($teacherId)) {
            $query = $query->where('s.teacher_id', $teacherId);
        }

        // 获取总记录数
        $total = $query->count();

        // 获取分页数据
        $list = $query->page($page, $pageSize)
            ->select()
            ->toArray();

        // 返回结果
        return $this->success([
            'list' => $list,
            'total' => $total
        ]);
    }

    /**
     * 获取课程表详情
     *
     * @param int $id 课程表ID
     * @return \think\Response
     */
    public function read($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询课程表详情
        $schedule = Schedule::alias('s')
            ->join('class sc', 's.class_id = sc.id', 'left')
            ->join('daily_course dc', 's.daily_course_id = dc.id', 'left')
            ->join('course c', 's.course_id = c.id', 'left')
            ->join('staff_archive t', 's.teacher_id = t.id', 'left')
            ->field('s.*, sc.name as class_name, dc.name as daily_course_name, c.name as course_name, t.name as teacher_name')
            ->where('s.id', $id)
            ->find();

        if (!$schedule) {
            return $this->error('课程表项不存在', null, 404);
        }

        // 返回结果
        return $this->success($schedule);
    }

    /**
     * 新增课程表项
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

        // 检查班级是否存在
        $class = SchoolClass::find($data['class_id']);
        if (!$class) {
            return $this->error('所选班级不存在');
        }

        // 检查日课程是否存在
        $dailyCourse = DailyCourse::find($data['daily_course_id']);
        if (!$dailyCourse) {
            return $this->error('所选课时不存在');
        }

        // 检查课程是否存在
        $course = Course::find($data['course_id']);
        if (!$course) {
            return $this->error('所选课程不存在');
        }

        // 检查教师是否存在
        $teacher = StaffArchive::find($data['teacher_id']);
        if (!$teacher) {
            return $this->error('所选教职工不存在');
        }

        // 检查是否已存在相同班级、相同日期、相同课时的课程安排
        $exists = Schedule::where([
            ['class_id', '=', $data['class_id']],
            ['date', '=', $data['date']],
            ['daily_course_id', '=', $data['daily_course_id']]
        ])->find();

        if ($exists) {
            return $this->error('该班级在此时段已有课程安排');
        }

        // 开启事务
        Db::startTrans();
        try {
            // 创建课程表项
            $schedule = new Schedule();
            $schedule->save($data);

            // 提交事务
            Db::commit();

            return $this->success(['id' => $schedule->id], '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('添加失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 批量添加课程表项
     *
     * @return \think\Response
     */
    public function batchAdd()
    {
        // 获取请求参数并自动转换字段名
        $data = $this->getInputData('post');

        // 验证是否提供了课程表项数组
        if (!isset($data['schedule_items']) || !is_array($data['schedule_items']) || empty($data['schedule_items'])) {
            return $this->error('课程表项数据不能为空');
        }

        $successCount = 0;
        $failureCount = 0;
        $failureItems = [];

        // 开启事务
        Db::startTrans();
        try {
            // 遍历处理每个课程表项
            foreach ($data['schedule_items'] as $item) {
                // 验证数据
                try {
                    $this->validate->scene('save')->check($item);
                } catch (ValidateException $e) {
                    $failureCount++;
                    $failureItems[] = [
                        'data' => $item,
                        'reason' => $e->getMessage()
                    ];
                    continue;
                }

                // 检查是否已存在相同班级、相同日期、相同课时的课程安排
                $exists = Schedule::where([
                    ['class_id', '=', $item['class_id']],
                    ['date', '=', $item['date']],
                    ['daily_course_id', '=', $item['daily_course_id']]
                ])->find();

                if ($exists) {
                    $failureCount++;
                    $failureItems[] = [
                        'data' => $item,
                        'reason' => '该班级在此时段已有课程安排'
                    ];
                    continue;
                }

                // 创建课程表项
                $schedule = new Schedule();
                $schedule->save($item);
                $successCount++;
            }

            // 提交事务
            Db::commit();

            return $this->success([
                'success' => true,
                'success_count' => $successCount,
                'failure_count' => $failureCount,
                'failure_items' => $failureItems
            ], "成功添加 {$successCount} 条记录，失败 {$failureCount} 条记录");
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('批量添加失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新课程表项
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

        // 查询课程表项是否存在
        $schedule = Schedule::find($data['id']);
        if (!$schedule) {
            return $this->error('课程表项不存在', null, 404);
        }

        // 检查班级是否存在
        $class = SchoolClass::find($data['class_id']);
        if (!$class) {
            return $this->error('所选班级不存在');
        }

        // 检查日课程是否存在
        $dailyCourse = DailyCourse::find($data['daily_course_id']);
        if (!$dailyCourse) {
            return $this->error('所选课时不存在');
        }

        // 检查课程是否存在
        $course = Course::find($data['course_id']);
        if (!$course) {
            return $this->error('所选课程不存在');
        }

        // 检查教师是否存在
        $teacher = StaffArchive::find($data['teacher_id']);
        if (!$teacher) {
            return $this->error('所选教职工不存在');
        }

        // 如果班级、日期或课时变更，检查是否与其他课程表项冲突
        if ($data['class_id'] != $schedule->class_id || $data['date'] != $schedule->date || $data['daily_course_id'] != $schedule->daily_course_id) {
            $exists = Schedule::where([
                ['id', '<>', $data['id']],
                ['class_id', '=', $data['class_id']],
                ['date', '=', $data['date']],
                ['daily_course_id', '=', $data['daily_course_id']]
            ])->find();

            if ($exists) {
                return $this->error('该班级在此时段已有课程安排');
            }
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新课程表项
            $schedule->save($data);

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
     * 删除课程表项
     *
     * @param int $id 课程表ID
     * @return \think\Response
     */
    public function delete($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询课程表项是否存在
        $schedule = Schedule::find($id);
        if (!$schedule) {
            return $this->error('课程表项不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 删除课程表项
            $schedule->delete();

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
     * 获取课程表视图
     * 
     * @return \think\Response
     */
    public function view()
    {
        // 获取请求参数
        $gradeId = Request::param('gradeId', '', 'intval');
        $startDate = Request::param('startDate', '', 'trim');
        $endDate = Request::param('endDate', '', 'trim');
        $classId = Request::param('classId', '', 'intval');

        // 参数验证
        if (empty($gradeId)) {
            return $this->error('年级ID不能为空');
        }

        if (empty($startDate) || empty($endDate)) {
            return $this->error('开始日期和结束日期不能为空');
        }

        // 获取指定年级的班级列表
        $classQuery = SchoolClass::where('grade_id', $gradeId)
            ->where('status', SchoolClass::STATUS_ENABLED);

        // 如果指定了班级ID，则只获取指定班级
        if (!empty($classId)) {
            $classQuery->where('id', $classId);
        }

        $classes = $classQuery->field('id, name')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        if (empty($classes)) {
            return $this->error('未找到该年级的班级信息');
        }

        // 获取日课程列表
        $dailyCourses = DailyCourse::where('status', DailyCourse::STATUS_ENABLED)
            ->field('id, name, start_time, end_time')
            ->order('sort', 'asc')
            ->select()
            ->toArray();

        if (empty($dailyCourses)) {
            return $this->error('未找到日课程信息');
        }

        // 生成日期范围数组
        $dates = [];
        $currentDate = strtotime($startDate);
        $endTimestamp = strtotime($endDate);
        while ($currentDate <= $endTimestamp) {
            $dateStr = date('Y-m-d', $currentDate);
            $weekday = $this->getWeekdayName(date('w', $currentDate));
            $dates[] = [
                'date' => $dateStr,
                'weekday' => $weekday
            ];
            $currentDate = strtotime('+1 day', $currentDate);
        }

        // 获取课程表数据
        $scheduleQuery = Schedule::alias('s')
            ->join('class sc', 's.class_id = sc.id', 'left')
            ->join('course c', 's.course_id = c.id', 'left')
            ->join('staff_archive t', 's.teacher_id = t.id', 'left')
            ->whereBetweenTime('s.date', $startDate, $endDate)
            ->where('sc.grade_id', $gradeId);

        // 如果指定了班级ID，则添加班级筛选条件
        if (!empty($classId)) {
            $scheduleQuery->where('s.class_id', $classId);
        }

        $scheduleData = $scheduleQuery->field('s.id as schedule_item_id, s.class_id, s.date, s.daily_course_id, s.course_id, c.name as course_name, s.teacher_id, t.name as teacher_name')
            ->select()
            ->toArray();

        // 构建课程表视图模型
        $viewModel = [];
        foreach ($dates as $date) {
            $dailyCoursesData = [];

            foreach ($dailyCourses as $dailyCourse) {
                $classesData = [];

                foreach ($classes as $class) {
                    // 查找对应的课程安排
                    $scheduleItem = null;
                    foreach ($scheduleData as $item) {
                        if ($item['date'] == $date['date'] && $item['daily_course_id'] == $dailyCourse['id'] && $item['class_id'] == $class['id']) {
                            $scheduleItem = [
                                'scheduleItemId' => $item['schedule_item_id'],
                                'courseId' => $item['course_id'],
                                'courseName' => $item['course_name'],
                                'teacherId' => $item['teacher_id'],
                                'teacherName' => $item['teacher_name']
                            ];
                            break;
                        }
                    }

                    $classData = [
                        'classId' => $class['id'],
                        'className' => $class['name'],
                    ];

                    if ($scheduleItem) {
                        $classData = array_merge($classData, $scheduleItem);
                    }

                    $classesData[] = $classData;
                }

                $dailyCoursesData[] = [
                    'id' => $dailyCourse['id'],
                    'name' => $dailyCourse['name'],
                    'startTime' => $dailyCourse['start_time'],
                    'endTime' => $dailyCourse['end_time'],
                    'classes' => $classesData
                ];
            }

            $viewModel[] = [
                'date' => $date['date'],
                'weekday' => $date['weekday'],
                'dailyCourses' => $dailyCoursesData
            ];
        }

        return $this->success($viewModel);
    }

    /**
     * 获取星期几的中文名称
     * 
     * @param int $week 星期几的数字表示（0-6，0表示星期日）
     * @return string 中文名称
     */
    private function getWeekdayName($week)
    {
        $weekdays = ['星期日', '星期一', '星期二', '星期三', '星期四', '星期五', '星期六'];
        return $weekdays[$week] ?? '未知';
    }
}
