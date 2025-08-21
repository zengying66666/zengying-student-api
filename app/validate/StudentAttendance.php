<?php

namespace app\validate;

use think\Validate;

/**
 * 学生考勤验证器
 */
class StudentAttendance extends Validate
{
    /**
     * 验证规则
     */
    protected $rule = [
        'id' => 'require|number',
        'studentId' => 'require|number',
        'classId' => 'require|number',
        'attendanceDate' => 'require|date',
        'attendanceType' => 'require|in:1,2,3',
        'status' => 'require|in:1,2,3,4,5',
        'minutes' => 'number|between:1,480',
        'leaveType' => 'in:1,2,3',
        'leaveReason' => 'max:255',
        'remark' => 'max:500',
        'ids' => 'require|array',
        'studentList' => 'require|array',
        'studentList.*.studentId' => 'require|number',
        'studentList.*.status' => 'require|in:1,2,3,4,5',
        'studentList.*.minutes' => 'number|between:1,480',
        'studentList.*.leaveType' => 'in:1,2,3',
        'studentList.*.leaveReason' => 'max:255',

        // 请假相关
        'leaveId' => 'require|number',
        'startDate' => 'require|date',
        'endDate' => 'require|date',
        'reason' => 'require|max:255',
        'approveRemark' => 'max:255'
    ];

    /**
     * 错误消息
     */
    protected $message = [
        'id.require' => 'ID不能为空',
        'id.number' => 'ID必须为数字',
        'studentId.require' => '学生ID不能为空',
        'studentId.number' => '学生ID必须为数字',
        'classId.require' => '班级ID不能为空',
        'classId.number' => '班级ID必须为数字',
        'attendanceDate.require' => '考勤日期不能为空',
        'attendanceDate.date' => '考勤日期格式不正确',
        'attendanceType.require' => '考勤类型不能为空',
        'attendanceType.in' => '考勤类型不正确',
        'status.require' => '考勤状态不能为空',
        'status.in' => '考勤状态不正确',
        'minutes.number' => '迟到/早退分钟数必须为数字',
        'minutes.between' => '迟到/早退分钟数必须在1-480之间',
        'leaveType.in' => '请假类型不正确',
        'leaveReason.max' => '请假原因最多不能超过255个字符',
        'remark.max' => '备注最多不能超过500个字符',
        'ids.require' => 'ID列表不能为空',
        'ids.array' => 'ID列表必须为数组',
        'studentList.require' => '学生列表不能为空',
        'studentList.array' => '学生列表必须为数组',
        'studentList.*.studentId.require' => '学生列表中的学生ID不能为空',
        'studentList.*.studentId.number' => '学生列表中的学生ID必须为数字',
        'studentList.*.status.require' => '学生列表中的考勤状态不能为空',
        'studentList.*.status.in' => '学生列表中的考勤状态不正确',
        'studentList.*.minutes.number' => '学生列表中的迟到/早退分钟数必须为数字',
        'studentList.*.minutes.between' => '学生列表中的迟到/早退分钟数必须在1-480之间',
        'studentList.*.leaveType.in' => '学生列表中的请假类型不正确',
        'studentList.*.leaveReason.max' => '学生列表中的请假原因最多不能超过255个字符',

        // 请假相关
        'leaveId.require' => '请假ID不能为空',
        'leaveId.number' => '请假ID必须为数字',
        'startDate.require' => '请假开始日期不能为空',
        'startDate.date' => '请假开始日期格式不正确',
        'endDate.require' => '请假结束日期不能为空',
        'endDate.date' => '请假结束日期格式不正确',
        'reason.require' => '请假原因不能为空',
        'reason.max' => '请假原因最多不能超过255个字符',
        'approveRemark.max' => '审批备注最多不能超过255个字符'
    ];

    /**
     * 验证场景
     */
    protected $scene = [
        'add' => [
            'studentId',
            'classId',
            'attendanceDate',
            'attendanceType',
            'status',
            'minutes',
            'leaveType',
            'leaveReason',
            'remark'
        ],
        'update' => [
            'id',
            'status',
            'minutes',
            'leaveType',
            'leaveReason',
            'remark'
        ],
        'delete' => ['id'],
        'batch_delete' => ['ids'],
        'batch_add' => [
            'classId',
            'attendanceDate',
            'attendanceType',
            'studentList'
        ],

        // 请假相关
        'leave_apply' => [
            'studentId',
            'classId',
            'leaveType',
            'startDate',
            'endDate',
            'reason'
        ],
        'leave_approve' => [
            'leaveId',
            'approveRemark'
        ],
        'leave_reject' => [
            'leaveId',
            'approveRemark'
        ]
    ];
}
