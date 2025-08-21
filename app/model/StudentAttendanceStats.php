<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 学生考勤统计模型
 */
class StudentAttendanceStats extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'student_attendance_stats';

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
     * 类型转换
     * @var array
     */
    protected $type = [
        'normal_count' => 'integer',
        'late_count' => 'integer',
        'early_leave_count' => 'integer',
        'leave_count' => 'integer',
        'absent_count' => 'integer',
        'attendance_rate' => 'float'
    ];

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
}
