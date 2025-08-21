<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 学生考勤模型
 */
class StudentAttendance extends Model
{
    /**
     * 数据表名称
     * @var string
     */
    protected $name = 'student_attendance';

    /**
     * 自动写入时间戳
     * @var bool
     */
    protected $autoWriteTimestamp = true;

    /**
     * 创建时间字段
     * @var string
     */
    protected $createTime = 'created_at';

    /**
     * 更新时间字段
     * @var string
     */
    protected $updateTime = 'updated_at';

    /**
     * 考勤状态常量
     */
    const STATUS_NORMAL = 1;  // 正常
    const STATUS_LATE = 2;    // 迟到
    const STATUS_EARLY = 3;   // 早退
    const STATUS_LEAVE = 4;   // 请假
    const STATUS_ABSENT = 5;  // 旷课

    /**
     * 请假类型常量
     */
    const LEAVE_TYPE_PERSONAL = 1; // 事假
    const LEAVE_TYPE_SICK = 2;     // 病假
    const LEAVE_TYPE_OTHER = 3;    // 其他

    /**
     * 请假状态常量
     */
    const LEAVE_STATUS_IN_SCHOOL = 1;  // 请假在校
    const LEAVE_STATUS_LEFT_SCHOOL = 2; // 已出校
    const LEAVE_STATUS_RETURNED = 3;   // 已回校

    /**
     * 是否允许出校常量
     */
    const ALLOW_LEAVE_NO = 0;  // 不允许出校
    const ALLOW_LEAVE_YES = 1; // 允许出校

    /**
     * 获取考勤状态文本
     * 
     * @param mixed $value
     * @param array $data
     * @return string
     */
    public function getStatusTextAttr($value, $data)
    {
        $status = isset($data['status']) ? $data['status'] : self::STATUS_NORMAL;
        $statusMap = [
            self::STATUS_NORMAL => '正常',
            self::STATUS_LATE => '迟到',
            self::STATUS_EARLY => '早退',
            self::STATUS_LEAVE => '请假',
            self::STATUS_ABSENT => '旷课',
        ];
        return $statusMap[$status] ?? '未知';
    }

    /**
     * 获取请假类型文本
     * 
     * @param mixed $value
     * @param array $data
     * @return string
     */
    public function getLeaveTypeTextAttr($value, $data)
    {
        $leaveType = isset($data['leave_type']) ? $data['leave_type'] : null;
        if ($leaveType === null) {
            return '';
        }

        $leaveTypeMap = [
            self::LEAVE_TYPE_PERSONAL => '事假',
            self::LEAVE_TYPE_SICK => '病假',
            self::LEAVE_TYPE_OTHER => '其他',
        ];
        return $leaveTypeMap[$leaveType] ?? '未知';
    }

    /**
     * 获取请假状态文本
     * 
     * @param mixed $value
     * @param array $data
     * @return string
     */
    public function getLeaveStatusTextAttr($value, $data)
    {
        $leaveStatus = isset($data['leave_status']) ? $data['leave_status'] : self::LEAVE_STATUS_IN_SCHOOL;
        $statusMap = [
            self::LEAVE_STATUS_IN_SCHOOL => '请假在校',
            self::LEAVE_STATUS_LEFT_SCHOOL => '已出校',
            self::LEAVE_STATUS_RETURNED => '已回校',
        ];
        return $statusMap[$leaveStatus] ?? '未知';
    }

    /**
     * 获取是否允许出校文本
     * 
     * @param mixed $value
     * @param array $data
     * @return string
     */
    public function getAllowLeaveSchoolTextAttr($value, $data)
    {
        $allow = isset($data['allow_leave_school']) ? $data['allow_leave_school'] : self::ALLOW_LEAVE_NO;
        return $allow ? '允许' : '不允许';
    }

    /**
     * 学生关联
     * 
     * @return \think\model\relation\BelongsTo
     */
    public function student()
    {
        return $this->belongsTo(StudentArchive::class, 'student_id');
    }

    /**
     * 班级关联
     * 
     * @return \think\model\relation\BelongsTo
     */
    public function class()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }
}
