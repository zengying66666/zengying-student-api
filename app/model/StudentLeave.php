<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 学生请假模型
 */
class StudentLeave extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'student_leave';

    /**
     * 主键
     * @var string
     */
    protected $pk = 'id';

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
     * 允许写入的字段
     * @var array
     */
    protected $allowField = [
        'student_id',
        'class_id',
        'leave_type',
        'start_date',
        'end_date',
        'days',
        'reason',
        'status',
        'approve_by',
        'approve_time',
        'approve_remark',
        'created_by'
    ];

    /**
     * 自动类型转换
     * @var array
     */
    protected $type = [
        'id' => 'integer',
        'student_id' => 'integer',
        'class_id' => 'integer',
        'leave_type' => 'integer',
        'days' => 'float',
        'status' => 'integer'
    ];

    /**
     * 日期时间字段自动格式化
     * @var array
     */
    protected $dateFormat = [
        'start_date' => 'Y-m-d',
        'end_date' => 'Y-m-d',
        'approve_time' => 'Y-m-d H:i:s',
        'created_at' => 'Y-m-d H:i:s',
        'updated_at' => 'Y-m-d H:i:s'
    ];

    /**
     * 请假类型枚举
     */
    const LEAVE_TYPE_PERSONAL = 1;
    const LEAVE_TYPE_SICK = 2;
    const LEAVE_TYPE_OTHER = 3;

    /**
     * 审批状态枚举
     */
    const STATUS_PENDING = 1;
    const STATUS_APPROVED = 2;
    const STATUS_REJECTED = 3;

    /**
     * 学生关联
     * @return \think\model\relation\BelongsTo
     */
    public function student()
    {
        return $this->belongsTo(StudentArchive::class, 'student_id');
    }

    /**
     * 班级关联
     * @return \think\model\relation\BelongsTo
     */
    public function class()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    /**
     * 请假类型获取器
     * @param mixed $value
     * @return string
     */
    public function getLeaveTypeTextAttr($value, $data)
    {
        $type = $data['leave_type'] ?? self::LEAVE_TYPE_PERSONAL;
        $map = [
            self::LEAVE_TYPE_PERSONAL => '事假',
            self::LEAVE_TYPE_SICK => '病假',
            self::LEAVE_TYPE_OTHER => '其他',
        ];
        return $map[$type] ?? '未知';
    }

    /**
     * 审批状态获取器
     * @param mixed $value
     * @return string
     */
    public function getStatusTextAttr($value, $data)
    {
        $status = $data['status'] ?? self::STATUS_PENDING;
        $map = [
            self::STATUS_PENDING => '待审批',
            self::STATUS_APPROVED => '已批准',
            self::STATUS_REJECTED => '已拒绝',
        ];
        return $map[$status] ?? '未知';
    }
}
