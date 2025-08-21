<?php

declare(strict_types=1);

namespace app\controller\student_management;

use app\BaseController;
use app\model\ClassModel;
use app\model\FeeRecord;
use app\model\Grade;
use app\model\Major;
use app\model\StudentArchive;
use app\model\StudentAttendance;
use app\model\StaffArchive;
use app\model\FeePlanGrade;
use think\facade\Db;
use think\facade\Request;

/**
 * 班级管理控制器
 * 
 * 用于处理班级管理页面所需的所有接口
 */
class ClassManagementController extends BaseController
{
    /**
     * 获取班级列表
     *
     * @return \think\Response
     */
    public function getClassList()
    {
        // 获取请求参数
        $page = Request::param('page', 1, 'intval');
        $pageSize = Request::param('pageSize', 10, 'intval');
        $className = Request::param('className', '', 'trim');
        $headTeacherId = Request::param('headTeacherId', '', 'intval');
        $gradeId = Request::param('gradeLevelId', '', 'intval');
        $headTeacherName = Request::param('headTeacherName', '', 'trim');

        // 构建查询
        $query = ClassModel::alias('c')
            ->leftJoin('grade g', 'c.grade_id = g.id')
            ->leftJoin('major m', 'c.major_id = m.id')
            ->field('c.id, c.name as className, g.name as gradeLevel, c.grade_id as gradeLevelId, 
                     c.major_id as majorId, m.name as majorName, c.head_teacher_id as headTeacherId, 
                     c.head_teacher_name as headTeacherName, c.counselor_name as counselorName, c.status, c.create_time as createTime')
            ->where('c.status', ClassModel::STATUS_ENABLED);

        // 应用筛选条件
        if (!empty($className)) {
            $query->where('c.name', 'like', "%{$className}%");
        }

        if (!empty($headTeacherId)) {
            $query->where('c.head_teacher_id', $headTeacherId);
        }

        if (!empty($gradeId)) {
            $query->where('c.grade_id', $gradeId);
        }

        if (!empty($headTeacherName)) {
            // 班主任名称匹配 head_teacher_name 或 counselor_name 字段
            $query->where(function ($query) use ($headTeacherName) {
                $query->whereOr([
                    ['c.head_teacher_name', 'like', "%{$headTeacherName}%"],
                    ['c.counselor_name', 'like', "%{$headTeacherName}%"]
                ]);
            });
        }

        // 获取总记录数
        $total = $query->count();

        // 获取分页数据
        $list = $query->page($page, $pageSize)
            ->order('c.id DESC')
            ->select()
            ->toArray();

        // 查询每个班级的实际学生数量
        if (!empty($list)) {
            $classIds = array_column($list, 'id');

            // 从学生档案表统计各班级学生数量
            $studentCounts = \app\model\StudentArchive::where('class_id', 'in', $classIds)
                ->group('class_id')
                ->column('count(*)', 'class_id');

            // 将统计结果添加到班级数据中
            foreach ($list as &$class) {
                $class['studentCount'] = $studentCounts[$class['id']] ?? 0;
            }
        }

        // 返回结果
        return $this->success([
            'data' => $list,
            'total' => $total
        ]);
    }

    /**
     * 获取班级下的学生列表
     *
     * @return \think\Response
     */
    public function getStudentsByClass()
    {
        // 获取并验证请求参数
        $params = $this->getStudentListParams();
        if (!$params['isValid']) {
            return $this->error($params['errorMessage'], null, $params['errorCode'] ?? 400);
        }

        // 构建查询对象
        $query = $this->buildStudentListQuery($params);

        // 应用筛选条件
        $this->applyStudentListFilters($query, $params);

        // 获取总记录数和分页数据
        $total = $query->count();
        $list = $query->page($params['page'], $params['pageSize'])
            ->order('s.id DESC')
            ->select()
            ->toArray();

        // 处理学生考勤状态信息
        $list = $this->processStudentsAttendanceInfo($list);

        // 返回结果
        return $this->success([
            'data' => $list,
            'total' => $total
        ]);
    }

    /**
     * 获取并验证学生列表参数
     * 
     * @return array 处理后的参数数组
     */
    private function getStudentListParams()
    {
        // 获取请求参数
        $page = Request::param('page', 1, 'intval');
        $pageSize = Request::param('pageSize', 10, 'intval');
        $classId = Request::param('classId', 0, 'intval');
        $studentName = Request::param('studentName', '', 'trim');
        $status = Request::param('status', '', 'intval');
        $attendanceStatus = Request::param('attendanceStatus', 0, 'intval');

        // 验证班级ID
        if (empty($classId)) {
            return [
                'isValid' => false,
                'errorMessage' => '班级ID不能为空'
            ];
        }

        // 获取班级信息
        $class = ClassModel::find($classId);
        if (!$class) {
            return [
                'isValid' => false,
                'errorMessage' => '班级不存在',
                'errorCode' => 404
            ];
        }

        return [
            'isValid' => true,
            'page' => $page,
            'pageSize' => $pageSize,
            'classId' => $classId,
            'studentName' => $studentName,
            'status' => $status,
            'attendanceStatus' => $attendanceStatus,
            'class' => $class,
            'today' => date('Y-m-d')
        ];
    }

    /**
     * 构建学生列表查询对象
     * 
     * @param array $params 请求参数
     * @return \think\db\Query 查询对象
     */
    private function buildStudentListQuery($params)
    {
        // 构建学生考勤状态子查询
        $attendanceSubQuery = $this->buildAttendanceSubQuery($params['today']);

        // 构建主查询
        return StudentArchive::alias('s')
            ->leftJoin('class c', 's.class_id = c.id')
            ->leftJoin('grade g', 'c.grade_id = g.id')
            ->leftJoin([$attendanceSubQuery => 'att'], 's.id = att.student_id')
            ->field('s.id, s.name as studentName, s.gender, s.birth_date, YEAR(CURDATE()) - YEAR(s.birth_date) as age,
                     s.class_id as classId, c.name as className, 
                     c.grade_id as gradeId, g.name as gradeName, 
                     s.guardian_name as parentName, s.guardian_phone as parentPhone,
                     s.guardian_address as address, s.admission_date as enrollDate, 
                     s.student_status as status, 
                     IFNULL(att.attendance_status, 1) as attendanceStatus, 
                     att.attendance_id, att.leave_status, att.is_overdue, 
                     att.leave_type, att.start_date, att.end_date')
            ->where('s.class_id', $params['classId']);
    }

    /**
     * 构建考勤状态子查询
     * 
     * @param string $today 当前日期
     * @return string SQL子查询
     */
    private function buildAttendanceSubQuery($today)
    {
        // 获取每个学生最新的未销假记录ID
        $latestRecordsSql = Db::table('student_attendance')
            ->alias('a1')
            ->field('a1.student_id, MAX(a1.id) as latest_id')
            ->where('a1.status', StudentAttendance::STATUS_LEAVE) // 请假状态
            ->where('a1.is_leave_closed', 0) // 未销假
            ->group('a1.student_id')
            ->buildSql();

        // 使用这些ID获取完整记录
        return Db::table('student_attendance')
            ->alias('a')
            ->join([$latestRecordsSql => 'latest'], 'a.id = latest.latest_id')
            ->field('a.student_id, a.id as attendance_id, a.leave_status, a.end_date < "' . $today . '" as is_overdue, a.leave_type,
                     a.start_date, a.end_date, 
                     CASE 
                        WHEN a.leave_status = ' . StudentAttendance::LEAVE_STATUS_LEFT_SCHOOL . ' THEN 3 
                        WHEN a.end_date < "' . $today . '" THEN 2 
                        ELSE 4 
                     END as attendance_status')
            ->buildSql();
    }

    /**
     * 应用学生列表筛选条件
     * 
     * @param \think\db\Query $query 查询对象
     * @param array $params 请求参数
     */
    private function applyStudentListFilters($query, $params)
    {
        // 学生姓名筛选
        if (!empty($params['studentName'])) {
            $query->where('s.name', 'like', "%{$params['studentName']}%");
        }

        // 学生状态筛选
        if ($params['status'] !== '' && $params['status'] !== 0) {
            $query->where('s.student_status', $params['status']);
        }

        // 考勤状态筛选
        if ($params['attendanceStatus'] > 0) {
            $this->applyAttendanceStatusFilter($query, $params['attendanceStatus']);
        }
    }

    /**
     * 应用考勤状态筛选
     * 
     * @param \think\db\Query $query 查询对象
     * @param int $attendanceStatus 考勤状态
     */
    private function applyAttendanceStatusFilter($query, $attendanceStatus)
    {
        if ($attendanceStatus == 1) {
            // 正常状态：没有未销假记录或所有记录均为NULL
            $query->where(function ($query) {
                $query->whereNull('att.attendance_status')
                    ->whereOr('att.attendance_status', 1);
            });
        } else {
            // 其他考勤状态：2-请假逾期未销假，3-已出校未归，4-请假中
            $query->where('att.attendance_status', $attendanceStatus);
        }
    }

    /**
     * 处理学生考勤状态信息
     * 
     * @param array $students 学生数据列表
     * @return array 处理后的学生数据
     */
    private function processStudentsAttendanceInfo($students)
    {
        foreach ($students as &$student) {
            // 格式化性别
            $student['gender'] = (int)$student['gender'];

            // 处理考勤状态文本
            $student['attendanceStatusText'] = $this->getAttendanceStatusText($student['attendanceStatus']);

            // 判断是否有异常考勤
            $student['hasAbnormalAttendance'] = $student['attendanceStatus'] > 1;

            // 添加异常考勤详细信息
            if ($student['hasAbnormalAttendance'] && isset($student['attendance_id'])) {
                $student['abnormalAttendances'] = [$this->formatAttendanceRecord($student)];
            } else {
                $student['abnormalAttendances'] = [];
            }

            // 判断学生是否可以请假（无未销假记录则可以请假）
            $student['canLeave'] = $student['attendanceStatus'] == 1;

            // 判断学生是否可以销假（有未销假记录则可以销假）
            $student['canCloseLeave'] = $student['attendanceStatus'] > 1 && $student['attendanceStatus'] != 3;

            // 删除中间临时字段
            unset(
                $student['attendance_id'],
                $student['leave_status'],
                $student['is_overdue'],
                $student['leave_type'],
                $student['start_date'],
                $student['end_date']
            );
        }

        return $students;
    }

    /**
     * 获取考勤状态文本
     * 
     * @param int $status 考勤状态代码
     * @return string 考勤状态文本
     */
    private function getAttendanceStatusText($status)
    {
        switch ($status) {
            case 2:
                return '请假逾期未销假';
            case 3:
                return '已出校未归';
            case 4:
                return '请假中';
            default:
                return '正常';
        }
    }

    /**
     * 格式化考勤记录
     * 
     * @param array $student 学生数据
     * @return array 格式化后的考勤记录
     */
    private function formatAttendanceRecord($student)
    {
        $leaveTypeMap = [
            StudentAttendance::LEAVE_TYPE_PERSONAL => '事假',
            StudentAttendance::LEAVE_TYPE_SICK => '病假',
            StudentAttendance::LEAVE_TYPE_OTHER => '其他'
        ];

        $leaveStatusMap = [
            StudentAttendance::LEAVE_STATUS_IN_SCHOOL => '请假在校',
            StudentAttendance::LEAVE_STATUS_LEFT_SCHOOL => '已出校',
            StudentAttendance::LEAVE_STATUS_RETURNED => '已回校'
        ];

        return [
            'id' => $student['attendance_id'],
            'student_id' => $student['id'],
            'leave_type' => $student['leave_type'],
            'start_date' => $student['start_date'],
            'end_date' => $student['end_date'],
            'leave_status' => $student['leave_status'],
            'leaveTypeText' => $leaveTypeMap[$student['leave_type']] ?? '未知',
            'leaveStatusText' => $leaveStatusMap[$student['leave_status']] ?? '未知',
            'is_overdue' => $student['is_overdue']
        ];
    }

    /**
     * 获取学生请假记录
     *
     * @return \think\Response
     */
    public function getStudentLeaveRecords()
    {
        // 获取请求参数
        $studentId = Request::param('studentId', 0, 'intval');

        // 验证学生ID
        if (empty($studentId)) {
            return $this->error('学生ID不能为空');
        }

        // 查询学生是否存在
        $student = StudentArchive::find($studentId);
        if (!$student) {
            return $this->error('学生不存在', null, 404);
        }

        // 构建查询
        $query = StudentAttendance::alias('a')
            ->leftJoin('class c', 'a.class_id = c.id')
            ->leftJoin('student_archive s', 'a.student_id = s.id')
            ->field('a.id, a.student_id as studentId, 
                    a.start_date as startDate, a.end_date as endDate, a.days, 
                    a.remark as reason, a.status, a.leave_type as leaveType,
                    a.leave_status as leaveStatus, a.allow_leave_school as allowLeaveSchool,
                    a.leave_school_time as leaveSchoolTime, a.return_school_time as returnSchoolTime,
                    a.created_by as createdBy, a.created_at as createdAt')
            ->where('a.student_id', $studentId)
            ->where('a.status', StudentAttendance::STATUS_LEAVE);

        // 获取列表数据
        $list = $query->order('a.created_at DESC')
            ->select()
            ->each(function ($item) {
                // 添加状态文本和请假类型文本
                $item['statusText'] = '请假';

                // 添加请假类型文本
                $leaveTypeMap = [
                    StudentAttendance::LEAVE_TYPE_PERSONAL => '事假',
                    StudentAttendance::LEAVE_TYPE_SICK => '病假',
                    StudentAttendance::LEAVE_TYPE_OTHER => '其他'
                ];
                $item['leaveTypeText'] = $leaveTypeMap[$item['leaveType']] ?? '未知';

                // 添加请假状态文本
                $leaveStatusMap = [
                    StudentAttendance::LEAVE_STATUS_IN_SCHOOL => '请假在校',
                    StudentAttendance::LEAVE_STATUS_LEFT_SCHOOL => '已出校',
                    StudentAttendance::LEAVE_STATUS_RETURNED => '已回校'
                ];
                $item['leaveStatusText'] = $leaveStatusMap[$item['leaveStatus']] ?? '未知';

                // 添加是否允许出校文本
                $item['allowLeaveSchoolText'] = $item['allowLeaveSchool'] ? '允许' : '不允许';

                return $item;
            })
            ->toArray();

        // 返回结果
        return $this->success([
            'data' => $list,
            'total' => count($list)
        ]);
    }

    /**
     * 获取学生收费记录
     *
     * @return \think\Response
     */
    public function getStudentFeeRecords()
    {
        // 获取请求参数
        $studentId = Request::param('studentId', 0, 'intval');
        $gradeId = Request::param('gradeId', 0, 'intval'); // 添加年级ID参数

        // 验证学生ID
        if (empty($studentId)) {
            return $this->error('学生ID不能为空');
        }

        // 查询学生是否存在
        $student = StudentArchive::find($studentId);
        if (!$student) {
            return $this->error('学生不存在', null, 404);
        }

        // 如果未提供年级ID，尝试从学生的班级中获取
        if (empty($gradeId)) {
            $class = ClassModel::find($student['class_id']);
            if ($class) {
                $gradeId = $class['grade_id'];
            }
        }

        // 构建查询
        $query = FeeRecord::alias('f')
            ->leftJoin('class c', 'f.class_id = c.id')
            ->leftJoin('fee_type t', 'f.fee_type_id = t.id')
            ->field('f.id, f.student_id as studentId, f.student_name as studentName, f.class_id as classId, 
                     c.name as className, f.fee_type_id as feeTypeId, t.name as feeType,
                     f.amount, f.created_at as paymentTime, f.payment_method as paymentMethod, f.remark,
                     f.operator_id as operatorId, f.operator_name as operatorName, f.fee_plan_id as feePlanId, f.fee_plan_name as feePlanName')
            ->where('f.student_id', $studentId);

        // 获取列表数据
        $list = $query->order('f.id DESC')
            ->select()
            ->toArray();

        // 返回结果
        return $this->success([
            'data' => $list,
            'total' => count($list)
        ]);
    }

    /**
     * 添加学生请假记录
     *
     * @return \think\Response
     */
    public function addStudentLeave()
    {
        // 获取请求数据
        $data = $this->getInputData('post');

        // 验证数据
        $validate = \think\facade\Validate::rule([
            'student_id' => 'require|number',
            'student_name' => 'require|max:50',
            'class_id' => 'require|number',
            'class_name' => 'require|max:50',
            'leave_type' => 'require|in:1,2,3',
            'start_date' => 'require|date',
            'end_date' => 'require|date',
            'reason' => 'require|max:500',
            'allow_leave_school' => 'require|in:0,1'
        ]);

        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }

        // 检查学生是否存在
        $student = StudentArchive::find($data['student_id']);
        if (!$student) {
            return $this->error('学生不存在', null, 404);
        }

        // 检查班级是否存在
        $class = ClassModel::find($data['class_id']);
        if (!$class) {
            return $this->error('班级不存在', null, 404);
        }

        // 检查该学生是否已有未销假的请假记录
        $existingLeave = StudentAttendance::where([
            'student_id' => $data['student_id'],
            'status' => StudentAttendance::STATUS_LEAVE,
            'is_leave_closed' => 0
        ])->find();

        if ($existingLeave) {
            return $this->error('该学生已有未销假的请假记录，不能重复请假');
        }

        // 计算请假天数
        $startTimestamp = strtotime($data['start_date']);
        $endTimestamp = strtotime($data['end_date']);
        $daysDiff = ($endTimestamp - $startTimestamp) / (60 * 60 * 24) + 1; // 包括开始和结束日期

        // 开始事务
        Db::startTrans();
        try {
            // 创建请假记录（考勤记录）
            $attendance = new StudentAttendance;
            $attendance->student_id = $data['student_id'];
            $attendance->class_id = $data['class_id'];
            $attendance->status = StudentAttendance::STATUS_LEAVE; // 请假状态
            $attendance->leave_type = $data['leave_type'];
            $attendance->start_date = $data['start_date'];
            $attendance->end_date = $data['end_date'];
            $attendance->days = $daysDiff;
            $attendance->remark = $data['reason'];
            $attendance->leave_status = StudentAttendance::LEAVE_STATUS_IN_SCHOOL; // 默认为请假在校状态
            $attendance->allow_leave_school = $data['allow_leave_school']; // 是否允许出校
            $attendance->created_by = $data['creator_name'] ?? '系统管理员';

            $attendance->save();

            // 提交事务
            Db::commit();

            return $this->success(['success' => true], '添加请假记录成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('添加请假记录失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 添加学生收费记录
     *
     * @return \think\Response
     */
    public function addStudentFee()
    {
        // 获取请求数据
        $data = $this->getInputData('post');

        // 验证数据
        $validate = \think\facade\Validate::rule([
            'student_id' => 'require|number',
            'student_name' => 'require|max:50',
            'class_id' => 'require|number',
            'class_name' => 'require|max:50',
            'grade_id' => 'require|number', // 添加年级ID验证
            'fee_type_id' => 'require|number',
            'fee_type' => 'require|max:50',
            'amount' => 'require|float|gt:0',
            'payment_method' => 'require|in:cash,bank,wechat,alipay,other',
            'remark' => 'max:200',
            'fee_plan_id' => 'number', // 新增：收费计划ID
            'fee_plan_name' => 'max:100' // 新增：收费计划名称
        ]);

        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }

        // 开始事务
        Db::startTrans();
        try {
            // 检查学生是否存在
            $student = StudentArchive::find($data['student_id']);
            if (!$student) {
                Db::rollback();
                return $this->error('学生不存在', null, 404);
            }

            // 检查班级是否存在
            $class = ClassModel::find($data['class_id']);
            if (!$class) {
                Db::rollback();
                return $this->error('班级不存在', null, 404);
            }

            // 检查是否存在未确认的相同收费计划记录
            // 只有当提供了收费计划ID时才进行检查
            if (isset($data['fee_plan_id']) && $data['fee_plan_id'] > 0) {
                $existingRecord = FeeRecord::where([
                    'student_id' => $data['student_id'],
                    'fee_plan_id' => $data['fee_plan_id'],
                    'finance_confirm' => 0
                ])->find();

                if ($existingRecord) {
                    Db::rollback();
                    return $this->error('该学生已有未确认的相同收费计划记录，请先确认或修改现有记录');
                }
            }

            // 创建收费记录
            $feeRecord = new FeeRecord;
            $feeRecord->student_id = $data['student_id'];
            $feeRecord->student_name = $data['student_name'];
            $feeRecord->class_id = $data['class_id'];
            $feeRecord->class_name = $data['class_name'];
            $feeRecord->grade_id = $data['grade_id']; // 添加年级ID
            $feeRecord->fee_type_id = $data['fee_type_id'];
            $feeRecord->fee_type = $data['fee_type'];
            $feeRecord->amount = $data['amount'];
            $feeRecord->payment_method = $data['payment_method'];
            $feeRecord->remark = $data['remark'] ?? '';

            // 添加收费计划ID和名称
            if (isset($data['fee_plan_id'])) {
                $feeRecord->fee_plan_id = $data['fee_plan_id'];
            }
            if (isset($data['fee_plan_name'])) {
                $feeRecord->fee_plan_name = $data['fee_plan_name'];
            }

            $feeRecord->operator_id = request()->userInfo['uid'] ?? 0;
            $feeRecord->operator_name = request()->userInfo['username'] ?? '系统管理员';
            $feeRecord->finance_confirm = 0; // 默认未财务确认
            $feeRecord->save();

            // 提交事务
            Db::commit();

            return $this->success([
                'success' => true,
                'recordId' => $feeRecord->id,
                'updateTime' => $feeRecord->updated_at
            ], '添加收费记录成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('添加收费记录失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 获取所有年级列表（用于下拉框）
     *
     * @return \think\Response
     */
    public function getGradeList()
    {
        // 查询所有启用状态的年级
        $grades = Grade::where('status', Grade::STATUS_ENABLED)
            ->field('id, name as gradeName, type as gradeCode, id as sortOrder')
            ->order('id ASC')
            ->select()
            ->toArray();

        return $this->success(['data' => $grades]);
    }

    /**
     * 获取班主任列表（用于下拉框）
     *
     * @return \think\Response
     */
    public function getTeacherList()
    {
        // 获取请求参数
        $keyword = Request::param('keyword', '', 'trim');

        // 构建查询
        $query = StaffArchive::where('is_head_teacher', 1)
            ->where('staff_type', StaffArchive::TYPE_TEACHER) // 确保是教师类型
            ->where('status', StaffArchive::STATUS_WORKING); // 确保是在职状态

        // 应用筛选条件
        if (!empty($keyword)) {
            $query->where('name', 'like', "%{$keyword}%");
        }

        // 获取列表数据
        $teachers = $query->field('id, name as teacherName, gender, id_number as contact, graduation_school as email, "班主任" as position, 1 as status')
            ->order('id ASC')
            ->select()
            ->toArray();

        return $this->success(['data' => $teachers]);
    }

    /**
     * 获取所有收费类型列表（用于下拉框）
     *
     * @return \think\Response
     */
    public function getFeeTypeList()
    {
        // 查询所有未删除的收费类型
        $feeTypes = \app\model\FeeType::where('is_deleted', 0)
            ->field('id, name as typeName, "" as description')
            ->order('id ASC')
            ->select()
            ->toArray();

        return $this->success(['data' => $feeTypes]);
    }

    /**
     * 获取收费计划列表
     * 
     * @return \think\Response
     */
    public function getFeePlanList()
    {
        // 获取请求参数
        $classId = Request::param('classId', 0, 'intval');
        $feeTypeId = Request::param('feeTypeId', 0, 'intval');
        $gradeId = Request::param('gradeId', 0, 'intval');

        // 查询条件
        $where = [];

        // 添加收费类型筛选条件
        if (!empty($feeTypeId)) {
            $where[] = ['p.fee_type_id', '=', $feeTypeId];
        }

        // 如果只提供了班级ID而没有提供年级ID，通过班级获取年级ID
        if (!empty($classId) && empty($gradeId)) {
            $class = ClassModel::find($classId);
            if ($class) {
                $gradeId = $class['grade_id'];
            } else {
                // 班级不存在，返回空数据
                return $this->success(['data' => [], 'total' => 0]);
            }
        }

        // 添加年级筛选条件
        if (!empty($gradeId)) {
            // 查询年级关联的收费计划
            $planIds = FeePlanGrade::where('grade_id', $gradeId)
                ->column('fee_plan_id');

            if (!empty($planIds)) {
                $where[] = ['p.id', 'in', $planIds];
            } else {
                // 如果没有找到关联的收费计划，返回空数组
                return $this->success(['data' => [], 'total' => 0]);
            }
        }

        // 构建查询
        $query = \app\model\FeePlan::alias('p')
            ->leftJoin('fee_type t', 'p.fee_type_id = t.id')
            ->field('p.id, p.fee_name as planName, p.amount, t.name as typeName, 
                    p.fee_type_id as typeId, p.start_time as startTime, 
                    p.end_time as endTime, p.operator as operatorName, 
                    p.operate_time as operateTime')
            ->where('p.is_deleted', 0);

        // 应用筛选条件
        if (!empty($where)) {
            $query->where($where);
        }

        // 获取数据
        $list = $query->order('p.id DESC')
            ->select()
            ->each(function ($item) use ($gradeId) {
                if (!empty($gradeId)) {
                    $grade = Grade::find($gradeId);
                    if ($grade) {
                        $item['gradeLevelId'] = $grade['id'];
                        $item['gradeLevelName'] = $grade['name'];
                    }
                }
                return $item;
            })
            ->toArray();

        return $this->success([
            'data' => $list,
            'total' => count($list)
        ]);
    }

    /**
     * 根据日期计算学年
     * 
     * 中国学年通常是从当年9月到次年8月，例如：
     * - 2023年9月到2024年8月为2023-2024学年
     * - 2024年2月属于2023-2024学年
     * 
     * @param string $date 日期字符串
     * @return string 学年，例如 "2023-2024"
     */
    protected function getAcademicYearFromDate($date)
    {
        // 解析日期
        $time = strtotime($date);
        if ($time === false) {
            return date('Y') . '-' . (date('Y') + 1); // 返回当前学年作为默认值
        }

        $year = intval(date('Y', $time));
        $month = intval(date('n', $time));

        // 如果是9月及以后，则学年开始年份为当年
        // 如果是8月及以前，则学年开始年份为上一年
        if ($month >= 9) {
            return $year . '-' . ($year + 1);
        } else {
            return ($year - 1) . '-' . $year;
        }
    }

    /**
     * 导出班级学生数据
     *
     * @return \think\Response
     */
    public function exportStudents()
    {
        // 获取请求参数
        $classId = Request::param('classId', 0, 'intval');

        // 验证班级ID
        if (empty($classId)) {
            return $this->error('班级ID不能为空');
        }

        // TODO: 实现导出Excel功能，需要引入PHPExcel等库
        // 返回示例数据
        return $this->success(['success' => true], '导出功能待实现');
    }

    /**
     * 获取班级收费计划列表
     *
     * @return \think\Response
     */
    public function getClassFeePlans()
    {
        // 获取请求参数
        $classId = Request::param('classId', 0, 'intval');
        $gradeId = Request::param('gradeId', 0, 'intval');

        // 如果提供了班级ID但没有提供年级ID，通过班级获取年级ID
        if (!empty($classId) && empty($gradeId)) {
            $class = ClassModel::find($classId);
            if ($class) {
                $gradeId = $class['grade_id'];
            } else {
                // 班级不存在，返回空数据
                return $this->success(['data' => [], 'total' => 0]);
            }
        }

        // 如果没有提供年级ID，返回错误
        if (empty($gradeId)) {
            return $this->error('年级ID不能为空');
        }

        // 查询年级关联的收费计划
        $planIds = FeePlanGrade::where('grade_id', $gradeId)
            ->column('fee_plan_id');

        // 构建查询
        $query = \app\model\FeePlan::alias('p')
            ->leftJoin('fee_type t', 'p.fee_type_id = t.id')
            ->where('p.is_deleted', 0);

        // 如果有关联的收费计划，添加条件
        if (!empty($planIds)) {
            $query->whereIn('p.id', $planIds);
        } else {
            // 如果没有关联的收费计划，返回空数据
            return $this->success(['data' => [], 'total' => 0]);
        }

        // 查询字段
        $query->field('p.id, p.fee_name as planName, p.amount, t.name as typeName, 
                p.fee_type_id as typeId, p.start_time as startTime, 
                p.end_time as endTime, p.operator as operatorName, 
                p.operate_time as operateTime');

        // 获取数据
        $plans = $query->order('p.id DESC')
            ->select()
            ->toArray();

        // 检查当前日期是否在收费期间内
        $currentDate = date('Y-m-d');
        foreach ($plans as &$plan) {
            $plan['isActive'] = ($currentDate >= $plan['startTime'] && $currentDate <= $plan['endTime']);
        }

        return $this->success([
            'data' => $plans,
            'total' => count($plans)
        ]);
    }

    /**
     * 获取班级收费计划列表，包含学生缴费状态
     *
     * @return \think\Response
     */
    public function getStudentClassFeePlans()
    {
        // 获取请求参数
        $classId = Request::param('classId', 0, 'intval');
        $studentId = Request::param('studentId', 0, 'intval');
        $gradeId = Request::param('gradeId', 0, 'intval');

        // 验证参数
        if (empty($studentId)) {
            return $this->error('学生ID不能为空');
        }

        // 检查学生是否存在
        $student = StudentArchive::find($studentId);
        if (!$student) {
            return $this->error('学生不存在', null, 404);
        }

        // 如果提供了班级ID但没有提供年级ID，通过班级获取年级ID
        if (!empty($classId) && empty($gradeId)) {
            $class = ClassModel::find($classId);
            if ($class) {
                $gradeId = $class['grade_id'];
            }
        }

        // 如果没有提供年级ID，通过学生的班级获取年级ID
        if (empty($gradeId)) {
            $class = ClassModel::find($student['class_id']);
            if ($class) {
                $gradeId = $class['grade_id'];
            } else {
                return $this->error('无法确定学生所属年级');
            }
        }

        // 查询年级关联的收费计划
        $planIds = FeePlanGrade::where('grade_id', $gradeId)
            ->column('fee_plan_id');

        // 构建查询
        $query = \app\model\FeePlan::alias('p')
            ->leftJoin('fee_type t', 'p.fee_type_id = t.id')
            ->where('p.is_deleted', 0);

        // 如果有关联的收费计划，添加条件
        if (!empty($planIds)) {
            $query->whereIn('p.id', $planIds);
        } else {
            // 如果没有关联的收费计划，返回空数据
            return $this->success(['data' => [], 'total' => 0]);
        }

        // 查询字段
        $query->field('p.id, p.fee_name as planName, p.amount, t.name as typeName, 
                p.fee_type_id as typeId, p.start_time as startTime, 
                p.end_time as endTime, p.operator as operatorName, 
                p.operate_time as operateTime');

        // 获取数据
        $plans = $query->order('p.id DESC')
            ->select()
            ->toArray();

        // 获取当前日期，虽然不再用于验证，但保留isActive字段以保持前端兼容性
        $currentDate = date('Y-m-d');
        foreach ($plans as &$plan) {
            $plan['isActive'] = true; // 始终设为true，不再验证日期范围

            // 查询与特定收费计划关联的记录
            $feeRecordQuery = "
                SELECT 
                    id,
                    amount,
                    finance_confirm,
                    fee_plan_id,
                    fee_plan_name
                FROM fee_record
                WHERE student_id = ? AND fee_type_id = ? AND fee_plan_id = ?
                ORDER BY id DESC
                LIMIT 1
            ";
            $feeRecord = Db::query($feeRecordQuery, [$studentId, $plan['typeId'], $plan['id']]);

            // 如果没有找到与特定计划关联的记录(兼容旧数据)，尝试查找类型匹配但没有指定计划的记录
            if (empty($feeRecord)) {
                $fallbackQuery = "
                    SELECT 
                        id,
                        amount,
                        finance_confirm,
                        fee_plan_id,
                        fee_plan_name
                    FROM fee_record
                    WHERE student_id = ? AND fee_type_id = ? AND (fee_plan_id IS NULL OR fee_plan_id = 0)
                    ORDER BY id DESC
                    LIMIT 1
                ";
                $feeRecord = Db::query($fallbackQuery, [$studentId, $plan['typeId']]);
            }

            // 获取该学生此费用类型的总缴费金额(用于统计显示)
            $totalAmountQuery = "
                SELECT SUM(amount) as total_amount
                FROM fee_record 
                WHERE student_id = ? AND fee_type_id = ?
            ";
            $totalResult = Db::query($totalAmountQuery, [$studentId, $plan['typeId']]);

            // 获取该学生特定收费计划的总缴费金额
            $planTotalQuery = "
                SELECT SUM(amount) as plan_total
                FROM fee_record 
                WHERE student_id = ? AND fee_type_id = ? AND fee_plan_id = ?
            ";
            $planTotalResult = Db::query($planTotalQuery, [$studentId, $plan['typeId'], $plan['id']]);

            // 初始化变量
            $paidAmount = !empty($totalResult[0]['total_amount']) ? $totalResult[0]['total_amount'] : 0;

            // 从缴费记录中提取数据
            $paymentRecordId = 0;
            $financialConfirmed = 0;
            $latestAmount = 0;
            $feePlanId = 0;
            $feePlanName = '';

            // 如果找到相关记录，获取详细信息
            if (!empty($feeRecord)) {
                $paymentRecordId = $feeRecord[0]['id'];
                $financialConfirmed = $feeRecord[0]['finance_confirm'];
                $latestAmount = $feeRecord[0]['amount'];
                $feePlanId = $feeRecord[0]['fee_plan_id'];
                $feePlanName = $feeRecord[0]['fee_plan_name'];
            }


            // 获取特定收费计划的总缴费金额
            $planPaidAmount = !empty($planTotalResult[0]['plan_total']) ? $planTotalResult[0]['plan_total'] : 0;

            $plan['paidAmount'] = $paidAmount; // 该学生此费用类型的总缴费额
            $plan['planPaidAmount'] = $planPaidAmount; // 该学生此特定收费计划的总缴费额
            $plan['paymentRecordId'] = $paymentRecordId;
            $plan['financialConfirmed'] = $financialConfirmed;
            $plan['currentRecordAmount'] = $latestAmount;
            $plan['feePlanId'] = $feePlanId;
            $plan['feePlanName'] = $feePlanName;

            // 判断缴费状态: 0-未缴费，1-已缴费
            // 使用当前记录金额(特定收费计划)而不是总金额来判断是否缴费
            if ($paymentRecordId > 0 && $latestAmount > 0) {
                $plan['paymentStatus'] = 1; // 已缴费
            } else {
                $plan['paymentStatus'] = 0; // 未缴费
            }
        }

        return $this->success([
            'data' => $plans,
            'total' => count($plans)
        ]);
    }

    /**
     * 记录学生出校
     *
     * @return \think\Response
     */
    public function recordStudentLeaveSchool()
    {
        // 获取请求数据
        $data = $this->getInputData('post');

        // 验证数据
        $validate = \think\facade\Validate::rule([
            'id' => 'require|number',
            'leave_school_time' => 'date'
        ]);

        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }

        // 查询请假记录
        $attendance = StudentAttendance::find($data['id']);
        if (!$attendance) {
            return $this->error('请假记录不存在', null, 404);
        }

        // 检查是否允许出校
        if ($attendance->allow_leave_school != StudentAttendance::ALLOW_LEAVE_YES) {
            return $this->error('该学生不允许出校');
        }

        // 检查请假状态
        if ($attendance->leave_status != StudentAttendance::LEAVE_STATUS_IN_SCHOOL) {
            return $this->error('只有请假在校状态的学生才能记录出校');
        }

        // 开始事务
        Db::startTrans();
        try {
            // 更新请假记录
            $attendance->leave_school_time = $data['leave_school_time'] ?? date('Y-m-d H:i:s');
            $attendance->leave_status = StudentAttendance::LEAVE_STATUS_LEFT_SCHOOL;
            $attendance->save();

            // 提交事务
            Db::commit();

            return $this->success(['success' => true], '记录出校成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('记录出校失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 记录学生回校
     *
     * @return \think\Response
     */
    public function recordStudentReturnSchool()
    {
        // 获取请求数据
        $data = $this->getInputData('post');

        // 验证数据
        $validate = \think\facade\Validate::rule([
            'id' => 'require|number',
            'return_school_time' => 'date'
        ]);

        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }

        // 查询请假记录
        $attendance = StudentAttendance::find($data['id']);
        if (!$attendance) {
            return $this->error('请假记录不存在', null, 404);
        }

        // 检查请假状态
        if ($attendance->leave_status != StudentAttendance::LEAVE_STATUS_LEFT_SCHOOL) {
            return $this->error('只有已出校状态的学生才能记录回校');
        }

        // 开始事务
        Db::startTrans();
        try {
            // 更新请假记录
            $attendance->return_school_time = $data['return_school_time'] ?? date('Y-m-d H:i:s');
            $attendance->leave_status = StudentAttendance::LEAVE_STATUS_RETURNED;
            $attendance->save();

            // 提交事务
            Db::commit();

            return $this->success(['success' => true], '记录回校成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('记录回校失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新学生缴费记录
     *
     * @return \think\Response
     */
    public function updateStudentFeeRecord()
    {
        // 获取请求数据
        $data = $this->request->param();

        // 验证数据
        $validate = \think\facade\Validate::rule([
            'paymentRecordId' => 'require|number',
            'amount' => 'require|float|gt:0',
            'paymentMethod' => 'require|in:cash,bank,wechat,alipay,other',
            'remark' => 'max:200',
            'feePlanId' => 'number', // 新增：收费计划ID
            'feePlanName' => 'max:100' // 新增：收费计划名称
        ]);

        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }

        // 开始事务并加锁
        Db::startTrans();
        try {
            // 使用悲观锁查询缴费记录，防止并发修改
            $feeRecord = FeeRecord::where('id', $data['paymentRecordId'])->lock(true)->find();
            if (!$feeRecord) {
                Db::rollback();
                return $this->error('缴费记录不存在或已被删除', null, 404);
            }

            // 检查是否已经财务确认
            if (!empty($feeRecord->finance_confirm)) {
                Db::rollback();
                return $this->error('已经财务确认的记录不能修改');
            }

            // 检查记录是否在此期间被修改
            if (isset($data['updateTime']) && $feeRecord->updated_at != $data['updateTime']) {
                Db::rollback();
                return $this->error('该记录已被其他用户修改，请刷新后重试');
            }

            // 更新缴费记录
            $feeRecord->amount = $data['amount'];
            $feeRecord->payment_method = $data['paymentMethod'];
            if (isset($data['remark'])) {
                $feeRecord->remark = $data['remark'];
            }

            // 更新收费计划ID和名称
            if (isset($data['feePlanId'])) {
                $feeRecord->fee_plan_id = $data['feePlanId'];
            }
            if (isset($data['feePlanName'])) {
                $feeRecord->fee_plan_name = $data['feePlanName'];
            }

            $feeRecord->save();

            // 提交事务
            Db::commit();

            return $this->success([
                'success' => true,
                'updateTime' => $feeRecord->updated_at
            ], '修改缴费记录成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('修改缴费记录失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 删除学生缴费记录
     *
     * @return \think\Response
     */
    public function deleteStudentFeeRecord()
    {
        // 获取请求参数
        $paymentRecordId = Request::param('paymentRecordId', 0, 'intval');

        // 验证参数
        if (empty($paymentRecordId)) {
            return $this->error('缴费记录ID不能为空');
        }

        // 开始事务并加锁
        Db::startTrans();
        try {
            // 使用悲观锁查询缴费记录，防止并发操作
            $feeRecord = FeeRecord::where('id', $paymentRecordId)->lock(true)->find();
            if (!$feeRecord) {
                Db::rollback();
                return $this->error('缴费记录不存在或已被删除', null, 404);
            }

            // 检查是否已经财务确认
            if (!empty($feeRecord->finance_confirm)) {
                Db::rollback();
                return $this->error('已经财务确认的记录不能删除');
            }

            // 删除缴费记录
            $feeRecord->delete();

            // 提交事务
            Db::commit();

            return $this->success(['success' => true], '删除缴费记录成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('删除缴费记录失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 销假操作
     * 
     * @return \think\Response
     */
    public function closeStudentLeave()
    {
        // 获取请求数据
        $data = $this->getInputData('post');

        // 验证数据
        $validate = \think\facade\Validate::rule([
            'id' => 'require|number',
            'remark' => 'max:500'
        ]);

        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }

        // 查询请假记录
        $attendance = StudentAttendance::find($data['id']);
        if (!$attendance) {
            return $this->error('请假记录不存在', null, 404);
        }

        // 检查是否已销假
        if ($attendance->is_leave_closed) {
            return $this->error('该请假记录已销假');
        }

        // 开始事务
        Db::startTrans();
        try {
            // 更新请假记录为已销假
            $attendance->is_leave_closed = 1;

            // 如果处于已出校状态，则自动更新为已回校
            if ($attendance->leave_status == StudentAttendance::LEAVE_STATUS_LEFT_SCHOOL) {
                $attendance->leave_status = StudentAttendance::LEAVE_STATUS_RETURNED;
                $attendance->return_school_time = $data['return_school_time'] ?? date('Y-m-d H:i:s');
            }

            // 添加备注信息
            if (!empty($data['remark'])) {
                // 如果原来有备注，则追加
                if (!empty($attendance->remark)) {
                    $attendance->remark .= "\n【销假备注】" . $data['remark'];
                } else {
                    $attendance->remark = "【销假备注】" . $data['remark'];
                }
            }

            $attendance->save();

            // 提交事务
            Db::commit();

            return $this->success(['success' => true], '销假成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('销假失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 检查学生是否可以请假
     *
     * @return \think\Response
     */
    public function checkStudentCanLeave()
    {
        // 获取请求参数
        $studentId = Request::param('studentId', 0, 'intval');

        // 验证学生ID
        if (empty($studentId)) {
            return $this->error('学生ID不能为空');
        }

        // 检查学生是否存在
        $student = StudentArchive::find($studentId);
        if (!$student) {
            return $this->error('学生不存在', null, 404);
        }

        // 检查该学生是否已有未销假的请假记录
        $existingLeave = StudentAttendance::where([
            'student_id' => $studentId,
            'status' => StudentAttendance::STATUS_LEAVE,
            'is_leave_closed' => 0
        ])->find();

        $canLeave = true;
        $message = '可以请假';
        $existingLeaveInfo = null;

        if ($existingLeave) {
            $canLeave = false;
            $message = '该学生已有未销假的请假记录，请先销假';

            // 提供现有请假记录的信息
            $existingLeaveInfo = [
                'id' => $existingLeave->id,
                'leaveType' => $existingLeave->leave_type,
                'startDate' => $existingLeave->start_date,
                'endDate' => $existingLeave->end_date,
                'leaveStatus' => $existingLeave->leave_status,
                'reason' => $existingLeave->remark
            ];
        }

        return $this->success([
            'canLeave' => $canLeave,
            'message' => $message,
            'existingLeave' => $existingLeaveInfo
        ]);
    }
}
