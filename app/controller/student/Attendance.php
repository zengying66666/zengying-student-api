<?php

declare(strict_types=1);

namespace app\controller\student;

use app\BaseController;
use app\model\ClassModel as SchoolClass;
use app\model\StudentArchive;
use app\model\StudentAttendance;
use app\model\StudentAttendanceStats;
use app\model\StudentLeave;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use think\facade\Db;
use think\facade\Request;
use think\facade\Validate;

/**
 * 学生考勤控制器
 */
class Attendance extends BaseController
{
    /**
     * 验证器
     * @var \app\validate\StudentAttendance
     */
    protected $validate;

    /**
     * 初始化
     */
    protected function initialize()
    {
        parent::initialize();
        $this->validate = new \app\validate\StudentAttendance();
    }

    /**
     * 获取考勤列表
     * 
     * @return \think\Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('pageNum', 1, 'intval');
        $pageSize = Request::param('pageSize', 10, 'intval');
        $name = Request::param('studentName', '', 'trim');
        $classId = Request::param('classId', '', 'intval');
        $status = Request::param('status', '', 'intval');
        $leaveType = Request::param('leaveType', '', 'intval');
        $leaveStatus = Request::param('leaveStatus', '', 'intval');
        $startDate = Request::param('startDate', '', 'trim');
        $endDate = Request::param('endDate', '', 'trim');
        $allowLeaveSchool = Request::param('allowLeaveSchool', '', 'intval');

        // 构建查询
        $query = StudentAttendance::alias('a')
            ->leftJoin('student_archive s', 'a.student_id = s.id')
            ->leftJoin('class c', 'a.class_id = c.id')
            ->field('a.*, s.name as student_name, s.student_number, c.name as class_name');

        // 应用筛选条件
        if (!empty($name)) {
            $query = $query->where('s.name', 'like', "%{$name}%");
        }

        if (!empty($classId)) {
            $query = $query->where('a.class_id', $classId);
        }

        if ($status !== '') {
            $query = $query->where('a.status', $status);
        }

        if ($leaveType !== '' && $status == StudentAttendance::STATUS_LEAVE) {
            $query = $query->where('a.leave_type', $leaveType);
        }

        if ($leaveStatus !== '' && $status == StudentAttendance::STATUS_LEAVE) {
            $query = $query->where('a.leave_status', $leaveStatus);
        }

        if ($allowLeaveSchool !== '' && $status == StudentAttendance::STATUS_LEAVE) {
            $query = $query->where('a.allow_leave_school', $allowLeaveSchool);
        }

        if (!empty($startDate)) {
            $query = $query->where('a.start_date', '>=', $startDate);
        }

        if (!empty($endDate)) {
            $query = $query->where('a.end_date', '<=', $endDate);
        }

        // 获取总记录数
        $total = $query->count();

        // 获取分页数据
        $list = $query->page($page, $pageSize)
            ->order('a.created_at DESC, a.id DESC')
            ->select()
            ->each(function ($item) {
                $item['status_text'] = $item->getStatusTextAttr(null, $item->toArray());

                // 添加请假类型文本
                if ($item['status'] == StudentAttendance::STATUS_LEAVE && isset($item['leave_type'])) {
                    $item['leave_type_text'] = $item->getLeaveTypeTextAttr(null, $item->toArray());
                } else {
                    $item['leave_type_text'] = '';
                }

                // 添加请假状态文本
                if ($item['status'] == StudentAttendance::STATUS_LEAVE && isset($item['leave_status'])) {
                    $item['leave_status_text'] = $item->getLeaveStatusTextAttr(null, $item->toArray());
                } else {
                    $item['leave_status_text'] = '';
                }

                // 添加是否允许出校文本
                if ($item['status'] == StudentAttendance::STATUS_LEAVE) {
                    $item['allow_leave_school_text'] = $item->getAllowLeaveSchoolTextAttr(null, $item->toArray());
                } else {
                    $item['allow_leave_school_text'] = '';
                }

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
     * 获取考勤详情
     * 
     * @param int $id 考勤ID
     * @return \think\Response
     */
    public function read($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询考勤详情
        $attendance = StudentAttendance::alias('a')
            ->leftJoin('student_archive s', 'a.student_id = s.id')
            ->leftJoin('class c', 'a.class_id = c.id')
            ->field('a.*, s.name as student_name, s.student_number, c.name as class_name')
            ->where('a.id', $id)
            ->find();

        if (!$attendance) {
            return $this->error('考勤记录不存在', null, 404);
        }

        $attendance['status_text'] = $attendance->getStatusTextAttr(null, $attendance->toArray());

        // 添加请假类型文本
        if ($attendance['status'] == StudentAttendance::STATUS_LEAVE && isset($attendance['leave_type'])) {
            $attendance['leave_type_text'] = $attendance->getLeaveTypeTextAttr(null, $attendance->toArray());
        } else {
            $attendance['leave_type_text'] = '';
        }

        // 添加请假状态文本
        if ($attendance['status'] == StudentAttendance::STATUS_LEAVE && isset($attendance['leave_status'])) {
            $attendance['leave_status_text'] = $attendance->getLeaveStatusTextAttr(null, $attendance->toArray());
        } else {
            $attendance['leave_status_text'] = '';
        }

        // 添加是否允许出校文本
        if ($attendance['status'] == StudentAttendance::STATUS_LEAVE) {
            $attendance['allow_leave_school_text'] = $attendance->getAllowLeaveSchoolTextAttr(null, $attendance->toArray());
        } else {
            $attendance['allow_leave_school_text'] = '';
        }

        // 转换为数组
        if ($attendance instanceof \think\Model) {
            $attendance = $attendance->toArray();
        }

        return $this->success($attendance);
    }

    /**
     * 添加考勤记录
     * 
     * @return \think\Response
     */
    public function save()
    {
        // 获取请求参数
        $params = $this->getInputData('post');

        try {
            // 参数验证
            $this->validate->scene('add')->check($params);
        } catch (\think\exception\ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查学生是否存在
        $student = StudentArchive::find($params['student_id']);
        if (!$student) {
            return $this->error('学生不存在');
        }

        // 检查班级是否存在
        $class = SchoolClass::find($params['class_id']);
        if (!$class) {
            return $this->error('班级不存在');
        }

        // 开启事务
        Db::startTrans();
        try {
            // 创建考勤记录
            $attendance = new StudentAttendance;
            $attendance->student_id = $params['student_id'];
            $attendance->class_id = $params['class_id'];
            $attendance->status = $params['status'];

            // 处理特殊状态的额外信息
            if (
                $params['status'] == StudentAttendance::STATUS_LATE ||
                $params['status'] == StudentAttendance::STATUS_EARLY
            ) {
                $attendance->minutes = $params['minutes'] ?? 0;
            }

            // 处理请假状态的额外信息
            if ($params['status'] == StudentAttendance::STATUS_LEAVE) {
                $attendance->leave_type = $params['leave_type'] ?? StudentAttendance::LEAVE_TYPE_PERSONAL;

                // 设置请假开始日期和结束日期
                $attendance->start_date = $params['start_date'] ?? date('Y-m-d');
                $attendance->end_date = $params['end_date'] ?? date('Y-m-d');

                // 计算请假天数
                if (isset($params['start_date']) && isset($params['end_date'])) {
                    $startTimestamp = strtotime($params['start_date']);
                    $endTimestamp = strtotime($params['end_date']);
                    $daysDiff = ($endTimestamp - $startTimestamp) / (60 * 60 * 24) + 1;
                    $attendance->days = $daysDiff;
                } else {
                    $attendance->days = 1;
                }

                // 设置请假状态和出校权限
                $attendance->leave_status = $params['leave_status'] ?? StudentAttendance::LEAVE_STATUS_IN_SCHOOL;
                $attendance->allow_leave_school = $params['allow_leave_school'] ?? StudentAttendance::ALLOW_LEAVE_NO;

                // 设置出校和回校时间
                if (isset($params['leave_school_time'])) {
                    $attendance->leave_school_time = $params['leave_school_time'];
                }

                if (isset($params['return_school_time'])) {
                    $attendance->return_school_time = $params['return_school_time'];
                }
            }

            $attendance->remark = $params['remark'] ?? '';
            $attendance->created_by = Request::param('operatorName', '系统');

            // 保存记录
            $attendance->save();

            // 更新统计数据
            $month = date('Y-m', strtotime($attendance->start_date ?? date('Y-m-d')));
            $this->updateMonthlyStatsByMonth($params['student_id'], $params['class_id'], $month);

            // 提交事务
            Db::commit();

            return $this->success(['id' => $attendance->id], '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('添加失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 批量添加考勤记录
     * 
     * @return \think\Response
     */
    public function batchAdd()
    {
        // 获取请求参数
        $params = $this->getInputData('post');

        try {
            // 参数验证
            $this->validate->scene('batch_add')->check($params);
        } catch (\think\exception\ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查班级是否存在
        $class = SchoolClass::find($params['class_id']);
        if (!$class) {
            return $this->error('班级不存在');
        }

        // 开启事务
        Db::startTrans();
        try {
            $successCount = 0;
            $failCount = 0;
            $duplicateCount = 0;

            foreach ($params['student_list'] as $item) {
                // 检查学生是否存在
                $student = StudentArchive::find($item['student_id']);
                if (!$student) {
                    $failCount++;
                    continue;
                }

                // 创建考勤记录
                $attendance = new StudentAttendance;
                $attendance->student_id = $item['student_id'];
                $attendance->class_id = $params['class_id'];
                $attendance->status = $item['status'];

                // 处理特殊状态的额外信息
                if (
                    $item['status'] == StudentAttendance::STATUS_LATE ||
                    $item['status'] == StudentAttendance::STATUS_EARLY
                ) {
                    $attendance->minutes = $item['minutes'] ?? 0;
                }

                // 处理请假状态的额外信息
                if ($item['status'] == StudentAttendance::STATUS_LEAVE) {
                    $attendance->leave_type = $item['leave_type'] ?? StudentAttendance::LEAVE_TYPE_PERSONAL;

                    // 设置请假开始日期和结束日期
                    $attendance->start_date = $item['start_date'] ?? date('Y-m-d');
                    $attendance->end_date = $item['end_date'] ?? date('Y-m-d');

                    // 计算请假天数
                    if (isset($item['start_date']) && isset($item['end_date'])) {
                        $startTimestamp = strtotime($item['start_date']);
                        $endTimestamp = strtotime($item['end_date']);
                        $daysDiff = ($endTimestamp - $startTimestamp) / (60 * 60 * 24) + 1;
                        $attendance->days = $daysDiff;
                    } else {
                        $attendance->days = 1;
                    }

                    // 设置请假状态和出校权限
                    $attendance->leave_status = $item['leave_status'] ?? StudentAttendance::LEAVE_STATUS_IN_SCHOOL;
                    $attendance->allow_leave_school = $item['allow_leave_school'] ?? StudentAttendance::ALLOW_LEAVE_NO;

                    // 设置出校和回校时间
                    if (isset($item['leave_school_time'])) {
                        $attendance->leave_school_time = $item['leave_school_time'];
                    }

                    if (isset($item['return_school_time'])) {
                        $attendance->return_school_time = $item['return_school_time'];
                    }
                }

                $attendance->remark = $item['remark'] ?? '';
                $attendance->created_by = Request::param('operatorName', '系统');

                // 保存记录
                if ($attendance->save()) {
                    $successCount++;
                    // 更新统计数据
                    $month = date('Y-m', strtotime($attendance->start_date ?? date('Y-m-d')));
                    $this->updateMonthlyStatsByMonth($item['student_id'], $params['class_id'], $month);
                } else {
                    $failCount++;
                }
            }

            // 提交事务
            Db::commit();

            return $this->success([
                'success_count' => $successCount,
                'fail_count' => $failCount,
                'duplicate_count' => $duplicateCount
            ], '批量添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            return $this->error('批量添加失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新考勤记录
     * 
     * @return \think\Response
     */
    public function update()
    {
        // 获取请求参数
        $params = $this->getInputData('put');

        try {
            // 参数验证
            $this->validate->scene('update')->check($params);
        } catch (\think\exception\ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询考勤记录
        $attendance = StudentAttendance::find($params['id']);
        if (!$attendance) {
            return $this->error('考勤记录不存在', null, 404);
        }

        // 更新数据
        $oldStatus = $attendance->status;
        $attendance->status = $params['status'];

        // 处理特殊状态的额外信息
        if (
            $params['status'] == StudentAttendance::STATUS_LATE ||
            $params['status'] == StudentAttendance::STATUS_EARLY
        ) {
            $attendance->minutes = $params['minutes'] ?? $attendance->minutes;
        } else {
            $attendance->minutes = 0;
        }

        // 处理请假状态的额外信息
        if ($params['status'] == StudentAttendance::STATUS_LEAVE) {
            $attendance->leave_type = $params['leave_type'] ?? $attendance->leave_type ?? StudentAttendance::LEAVE_TYPE_PERSONAL;

            // 设置请假开始日期和结束日期
            $attendance->start_date = $params['start_date'] ?? $attendance->start_date ?? date('Y-m-d');
            $attendance->end_date = $params['end_date'] ?? $attendance->end_date ?? date('Y-m-d');

            // 计算请假天数
            if (isset($params['start_date']) && isset($params['end_date'])) {
                $startTimestamp = strtotime($params['start_date']);
                $endTimestamp = strtotime($params['end_date']);
                $daysDiff = ($endTimestamp - $startTimestamp) / (60 * 60 * 24) + 1;
                $attendance->days = $daysDiff;
            } else if (isset($attendance->start_date) && isset($attendance->end_date)) {
                $startTimestamp = strtotime($attendance->start_date);
                $endTimestamp = strtotime($attendance->end_date);
                $daysDiff = ($endTimestamp - $startTimestamp) / (60 * 60 * 24) + 1;
                $attendance->days = $daysDiff;
            } else {
                $attendance->days = 1;
            }

            // 更新请假状态和出校权限
            if (isset($params['leave_status'])) {
                $attendance->leave_status = $params['leave_status'];
            }

            if (isset($params['allow_leave_school'])) {
                $attendance->allow_leave_school = $params['allow_leave_school'];
            }

            // 更新出校和回校时间
            if (isset($params['leave_school_time'])) {
                $attendance->leave_school_time = $params['leave_school_time'];
            }

            if (isset($params['return_school_time'])) {
                $attendance->return_school_time = $params['return_school_time'];
            }
        } else {
            // 如果不是请假状态，清空相关字段
            $attendance->leave_type = null;
            $attendance->start_date = null;
            $attendance->end_date = null;
            $attendance->days = 0;
            $attendance->leave_status = null;
            $attendance->allow_leave_school = StudentAttendance::ALLOW_LEAVE_NO;
            $attendance->leave_school_time = null;
            $attendance->return_school_time = null;
        }

        $attendance->remark = $params['remark'] ?? $attendance->remark;

        // 保存记录
        Db::startTrans();
        try {
            $attendance->save();

            // 如果状态有变更，更新统计数据
            if ($oldStatus != $params['status']) {
                $month = date('Y-m', strtotime($attendance->start_date ?? date('Y-m-d')));
                $this->updateMonthlyStatsByMonth($attendance->student_id, $attendance->class_id, $month);
            }

            Db::commit();
            return $this->success(null, '更新成功');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('更新失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 删除考勤记录
     * 
     * @param int $id 考勤ID
     * @return \think\Response
     */
    public function delete($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询考勤记录
        $attendance = StudentAttendance::find($id);
        if (!$attendance) {
            return $this->error('考勤记录不存在', null, 404);
        }

        // 保存需要更新统计的信息
        $student_id = $attendance->student_id;
        $class_id = $attendance->class_id;
        $month = date('Y-m', strtotime($attendance->start_date ?? date('Y-m-d')));

        // 删除记录
        Db::startTrans();
        try {
            $attendance->delete();

            // 更新统计数据
            $this->updateMonthlyStatsByMonth($student_id, $class_id, $month);

            Db::commit();
            return $this->success(null, '删除成功');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('删除失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 批量删除考勤记录
     * 
     * @return \think\Response
     */
    public function batchDelete()
    {
        // 获取请求参数
        $params = $this->getInputData('delete');

        try {
            // 参数验证
            $this->validate->scene('batch_delete')->check($params);
        } catch (\think\exception\ValidateException $e) {
            return $this->error($e->getMessage());
        }

        $ids = $params['ids'];

        // 查询所有待删除记录
        $attendances = StudentAttendance::where('id', 'in', $ids)->select();
        if ($attendances->isEmpty()) {
            return $this->error('没有找到符合条件的考勤记录', null, 404);
        }

        // 存储需要更新统计的信息
        $updateStatsInfo = [];
        foreach ($attendances as $attendance) {
            $month = date('Y-m', strtotime($attendance->start_date ?? date('Y-m-d')));
            $updateStatsInfo[$month][] = [
                'student_id' => $attendance->student_id,
                'class_id' => $attendance->class_id,
            ];
        }

        // 开启事务
        Db::startTrans();
        try {
            // 批量删除记录
            StudentAttendance::destroy($ids);

            // 更新统计数据
            foreach ($updateStatsInfo as $month => $students) {
                foreach ($students as $info) {
                    $this->updateMonthlyStatsByMonth($info['student_id'], $info['class_id'], $month);
                }
            }

            // 提交事务
            Db::commit();
            return $this->success(['count' => count($ids)], '批量删除成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('批量删除失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 获取考勤统计数据
     * 
     * @return \think\Response
     */
    public function getStats()
    {
        // 获取请求参数
        $page = Request::param('pageNum', 1, 'intval');
        $pageSize = Request::param('pageSize', 10, 'intval');
        $name = Request::param('name', '', 'trim');
        $classId = Request::param('classId', '', 'intval');
        $month = Request::param('month', date('Y-m'), 'trim');

        // 构建查询
        $query = StudentAttendanceStats::alias('s')
            ->leftJoin('student_archive a', 's.student_id = a.id')
            ->leftJoin('class c', 's.class_id = c.id')
            ->field('s.*, a.name as student_name, a.student_number, c.name as class_name');

        // 应用筛选条件
        if (!empty($name)) {
            $query = $query->where('a.name', 'like', "%{$name}%");
        }

        if (!empty($classId)) {
            $query = $query->where('s.class_id', $classId);
        }

        if (!empty($month)) {
            $query = $query->where('s.month', $month);
        }

        // 获取总记录数
        $total = $query->count();

        // 获取分页数据
        $list = $query->page($page, $pageSize)
            ->order('s.attendance_rate DESC, s.id ASC')
            ->select();

        // 返回结果
        return $this->success([
            'total' => $total,
            'list' => $list
        ]);
    }

    /**
     * 导出考勤统计数据
     * 
     * @return \think\Response
     */
    public function exportStats()
    {
        // 获取请求参数
        $name = Request::param('name', '', 'trim');
        $classId = Request::param('classId', '', 'intval');
        $month = Request::param('month', date('Y-m'), 'trim');

        // 构建查询
        $query = StudentAttendanceStats::alias('s')
            ->leftJoin('student_archive a', 's.student_id = a.id')
            ->leftJoin('class c', 's.class_id = c.id')
            ->field('s.*, a.name as student_name, a.student_number, c.name as class_name');

        // 应用筛选条件
        if (!empty($name)) {
            $query = $query->where('a.name', 'like', "%{$name}%");
        }

        if (!empty($classId)) {
            $query = $query->where('s.class_id', $classId);
        }

        if (!empty($month)) {
            $query = $query->where('s.month', $month);
        }

        // 获取数据
        $list = $query->order('s.attendance_rate DESC, s.id ASC')
            ->select();

        if ($list->isEmpty()) {
            return $this->error('没有找到符合条件的数据', null, 404);
        }

        try {
            // 创建Spreadsheet对象
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();

            // 设置表头
            $sheet->setCellValue('A1', '序号');
            $sheet->setCellValue('B1', '学号');
            $sheet->setCellValue('C1', '姓名');
            $sheet->setCellValue('D1', '班级');
            $sheet->setCellValue('E1', '月份');
            $sheet->setCellValue('F1', '正常出勤次数');
            $sheet->setCellValue('G1', '迟到次数');
            $sheet->setCellValue('H1', '早退次数');
            $sheet->setCellValue('I1', '请假次数');
            $sheet->setCellValue('J1', '旷课次数');
            $sheet->setCellValue('K1', '出勤率(%)');

            // 填充数据
            $row = 2;
            foreach ($list as $key => $item) {
                $sheet->setCellValue('A' . $row, $key + 1);
                $sheet->setCellValue('B' . $row, $item['student_number']);
                $sheet->setCellValue('C' . $row, $item['student_name']);
                $sheet->setCellValue('D' . $row, $item['class_name']);
                $sheet->setCellValue('E' . $row, $item['month']);
                $sheet->setCellValue('F' . $row, $item['normal_count']);
                $sheet->setCellValue('G' . $row, $item['late_count']);
                $sheet->setCellValue('H' . $row, $item['early_leave_count']);
                $sheet->setCellValue('I' . $row, $item['leave_count']);
                $sheet->setCellValue('J' . $row, $item['absent_count']);
                $sheet->setCellValue('K' . $row, $item['attendance_rate'] . '%');
                $row++;
            }

            // 调整列宽
            foreach (range('A', 'K') as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }

            // 设置文件名
            $filename = '学生考勤统计-' . $month . '-' . date('YmdHis') . '.xlsx';

            // 创建Writer对象
            $writer = new Xlsx($spreadsheet);

            // 设置响应头
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $filename . '"');
            header('Cache-Control: max-age=0');

            // 输出文件
            $writer->save('php://output');
            exit;
        } catch (\Exception $e) {
            return $this->error('导出失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 获取班级考勤统计
     * 
     * @return \think\Response
     */
    public function getClassStats()
    {
        // 获取请求参数
        $classId = Request::param('classId', 0, 'intval');
        $month = Request::param('month', date('Y-m'), 'trim');

        if (empty($classId)) {
            return $this->error('班级ID不能为空');
        }

        // 检查班级是否存在
        $class = SchoolClass::find($classId);
        if (!$class) {
            return $this->error('班级不存在', null, 404);
        }

        // 查询班级考勤统计数据
        $stats = StudentAttendanceStats::where([
            'class_id' => $classId,
            'month' => $month
        ])->select();

        if ($stats->isEmpty()) {
            return $this->success([
                'class_name' => $class->name,
                'month' => $month,
                'normal_count' => 0,
                'late_count' => 0,
                'early_leave_count' => 0,
                'leave_count' => 0,
                'absent_count' => 0,
                'average_attendance_rate' => 0,
                'student_count' => 0
            ]);
        }

        // 汇总数据
        $normalCount = $stats->sum('normal_count');
        $lateCount = $stats->sum('late_count');
        $earlyLeaveCount = $stats->sum('early_leave_count');
        $leaveCount = $stats->sum('leave_count');
        $absentCount = $stats->sum('absent_count');
        $studentCount = $stats->count();
        $averageAttendanceRate = $studentCount > 0 ? round($stats->sum('attendance_rate') / $studentCount, 2) : 0;

        // 返回结果
        return $this->success([
            'class_name' => $class->name,
            'month' => $month,
            'normal_count' => $normalCount,
            'late_count' => $lateCount,
            'early_leave_count' => $earlyLeaveCount,
            'leave_count' => $leaveCount,
            'absent_count' => $absentCount,
            'average_attendance_rate' => $averageAttendanceRate,
            'student_count' => $studentCount
        ]);
    }

    /**
     * 获取请假列表
     * 
     * @return \think\Response
     */
    public function leaveList()
    {
        // 获取请求参数
        $page = Request::param('pageNum', 1, 'intval');
        $pageSize = Request::param('pageSize', 10, 'intval');
        $name = Request::param('name', '', 'trim');
        $classId = Request::param('classId', '', 'intval');
        $status = Request::param('status', '', 'intval');
        $leaveType = Request::param('leaveType', '', 'intval');
        $startDate = Request::param('startDate', '', 'trim');
        $endDate = Request::param('endDate', '', 'trim');

        // 构建查询
        $query = StudentLeave::alias('l')
            ->leftJoin('student_archive s', 'l.student_id = s.id')
            ->leftJoin('class c', 'l.class_id = c.id')
            ->field('l.*, s.name as student_name, s.student_number, c.name as class_name');

        // 应用筛选条件
        if (!empty($name)) {
            $query = $query->where('s.name', 'like', "%{$name}%");
        }

        if (!empty($classId)) {
            $query = $query->where('l.class_id', $classId);
        }

        if ($status !== '') {
            $query = $query->where('l.status', $status);
        }

        if ($leaveType !== '') {
            $query = $query->where('l.leave_type', $leaveType);
        }

        if (!empty($startDate)) {
            $query = $query->where('l.start_date', '>=', $startDate);
        }

        if (!empty($endDate)) {
            $query = $query->where('l.end_date', '<=', $endDate);
        }

        // 获取总记录数
        $total = $query->count();

        // 获取分页数据
        $list = $query->page($page, $pageSize)
            ->order('l.start_date DESC, l.id DESC')
            ->select()
            ->each(function ($item) {
                $item['leave_type_text'] = $item->leave_type_text;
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
     * 获取请假详情
     * 
     * @param int $id 请假ID
     * @return \think\Response
     */
    public function leaveDetail($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询请假详情
        $leave = StudentLeave::alias('l')
            ->leftJoin('student_archive s', 'l.student_id = s.id')
            ->leftJoin('class c', 'l.class_id = c.id')
            ->field('l.*, s.name as student_name, s.student_number, c.name as class_name')
            ->where('l.id', $id)
            ->find();

        if (!$leave) {
            return $this->error('请假记录不存在', null, 404);
        }

        $leave['leave_type_text'] = $leave->leave_type_text;
        $leave['status_text'] = $leave->status_text;

        // 转换为数组
        if ($leave instanceof \think\Model) {
            $leave = $leave->toArray();
        }

        return $this->success($leave);
    }

    /**
     * 更新月度考勤统计数据（通过月份）
     * 
     * @param int $studentId 学生ID
     * @param int $classId 班级ID
     * @param string $month 统计月份（格式：Y-m）
     * @return bool
     */
    private function updateMonthlyStatsByMonth($studentId, $classId, $month)
    {
        // 查询该月考勤数据
        $stats = [
            'normal_count' => StudentAttendance::where([
                'student_id' => $studentId,
                'status' => StudentAttendance::STATUS_NORMAL
            ])->whereRaw("DATE_FORMAT(start_date, '%Y-%m') = ?", [$month])->count(),

            'late_count' => StudentAttendance::where([
                'student_id' => $studentId,
                'status' => StudentAttendance::STATUS_LATE
            ])->whereRaw("DATE_FORMAT(start_date, '%Y-%m') = ?", [$month])->count(),

            'early_leave_count' => StudentAttendance::where([
                'student_id' => $studentId,
                'status' => StudentAttendance::STATUS_EARLY
            ])->whereRaw("DATE_FORMAT(start_date, '%Y-%m') = ?", [$month])->count(),

            'leave_count' => StudentAttendance::where([
                'student_id' => $studentId,
                'status' => StudentAttendance::STATUS_LEAVE
            ])->whereRaw("DATE_FORMAT(start_date, '%Y-%m') = ?", [$month])->count(),

            'absent_count' => StudentAttendance::where([
                'student_id' => $studentId,
                'status' => StudentAttendance::STATUS_ABSENT
            ])->whereRaw("DATE_FORMAT(start_date, '%Y-%m') = ?", [$month])->count()
        ];

        // 计算出勤率
        $totalCount = array_sum($stats);
        $stats['attendance_rate'] = $totalCount > 0
            ? round(($stats['normal_count'] / $totalCount) * 100, 2)
            : 0;

        // 查找或创建统计记录
        $statsRecord = StudentAttendanceStats::where([
            'student_id' => $studentId,
            'month' => $month
        ])->findOrEmpty();

        if ($statsRecord->isEmpty()) {
            // 创建新记录
            $statsRecord = new StudentAttendanceStats();
            $statsRecord->student_id = $studentId;
            $statsRecord->class_id = $classId;
            $statsRecord->month = $month;
        }

        // 更新统计数据
        $statsRecord->normal_count = $stats['normal_count'];
        $statsRecord->late_count = $stats['late_count'];
        $statsRecord->early_leave_count = $stats['early_leave_count'];
        $statsRecord->leave_count = $stats['leave_count'];
        $statsRecord->absent_count = $stats['absent_count'];
        $statsRecord->attendance_rate = $stats['attendance_rate'];

        return $statsRecord->save();
    }

    /**
     * 申请请假
     * 
     * @return \think\Response
     */
    public function applyLeave()
    {
        // 获取请求参数
        $params = $this->getInputData('post');

        try {
            // 参数验证
            $this->validate->scene('leave_apply')->check($params);
        } catch (\think\exception\ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查学生是否存在
        $student = StudentArchive::find($params['student_id']);
        if (!$student) {
            return $this->error('学生不存在');
        }

        // 检查班级是否存在
        $class = SchoolClass::find($params['class_id']);
        if (!$class) {
            return $this->error('班级不存在');
        }

        // 检查日期是否合法
        if (strtotime($params['start_date']) > strtotime($params['end_date'])) {
            return $this->error('开始日期不能大于结束日期');
        }

        // 计算请假天数
        $days = (strtotime($params['end_date']) - strtotime($params['start_date'])) / (24 * 60 * 60) + 1;

        // 创建考勤记录（请假）
        Db::startTrans();
        try {
            // 创建请假记录
            $attendance = new StudentAttendance();
            $attendance->student_id = $params['student_id'];
            $attendance->class_id = $params['class_id'];
            $attendance->status = StudentAttendance::STATUS_LEAVE;
            $attendance->leave_type = $params['leave_type'];
            $attendance->start_date = $params['start_date'];
            $attendance->end_date = $params['end_date'];
            $attendance->days = $days;
            $attendance->remark = $params['reason'];
            $attendance->leave_status = StudentAttendance::LEAVE_STATUS_IN_SCHOOL; // 默认为请假在校状态
            $attendance->allow_leave_school = $params['allow_leave_school'] ?? StudentAttendance::ALLOW_LEAVE_NO;
            $attendance->created_by = Request::param('operatorName', '系统');
            $attendance->save();

            // 更新统计数据
            $month = date('Y-m', strtotime($params['start_date']));
            $this->updateMonthlyStatsByMonth($params['student_id'], $params['class_id'], $month);

            Db::commit();
            return $this->success(['success' => true], '申请请假成功');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('申请请假失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 记录学生出校
     * 
     * @return \think\Response
     */
    public function leaveSchool()
    {
        // 获取请求参数
        $params = $this->getInputData('put');

        try {
            // 参数验证
            $this->validate->scene('leave_school')->check($params);
        } catch (\think\exception\ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询请假记录
        $attendance = StudentAttendance::find($params['id']);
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
            $attendance->leave_school_time = $params['leave_school_time'] ?? date('Y-m-d H:i:s');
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
    public function returnSchool()
    {
        // 获取请求参数
        $params = $this->getInputData('put');

        try {
            // 参数验证
            $this->validate->scene('return_school')->check($params);
        } catch (\think\exception\ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询请假记录
        $attendance = StudentAttendance::find($params['id']);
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
            $attendance->return_school_time = $params['return_school_time'] ?? date('Y-m-d H:i:s');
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
}
