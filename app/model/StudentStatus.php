<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 学籍信息模型
 */
class StudentStatus extends Model
{
    // 设置表名
    protected $name = 'student_status';

    // 自动时间戳
    protected $autoWriteTimestamp = true;

    // 设置字段信息
    protected $schema = [
        'id'                    => 'int',
        'student_id'            => 'int',
        'student_number'        => 'string',
        'admission_date'        => 'date',
        'major'                 => 'string',
        'class_id'              => 'int',
        'origin_place'          => 'string',
        'origin_school'         => 'string',
        'graduation_date'       => 'date',
        'diploma_number'        => 'string',
        'graduation_destination' => 'string',
        'student_status'        => 'int',
        'remark'                => 'string',
        'created_at'            => 'datetime',
        'updated_at'            => 'datetime',
        'created_by'            => 'string',
        'updated_by'            => 'string',
    ];

    // 学籍状态常量
    const STATUS_IN_SCHOOL = 1;   // 在校
    const STATUS_TRANSFERRED = 2; // 转学
    const STATUS_SUSPENDED = 3;   // 休学
    const STATUS_RESUMED = 4;     // 复学
    const STATUS_GRADUATED = 5;   // 毕业

    // 状态文本映射
    public static $statusTextMap = [
        self::STATUS_IN_SCHOOL    => '在校',
        self::STATUS_TRANSFERRED  => '转学',
        self::STATUS_SUSPENDED    => '休学',
        self::STATUS_RESUMED      => '复学',
        self::STATUS_GRADUATED    => '毕业',
    ];

    /**
     * 获取状态文本
     */
    public function getStatusTextAttr()
    {
        return self::$statusTextMap[$this->student_status] ?? '未知状态';
    }

    /**
     * 获取毕业日期
     */
    public function getGraduationDateAttr($value)
    {
        return $value ? date('Y-m-d', strtotime($value)) : null;
    }

    /**
     * 获取入学日期
     */
    public function getAdmissionDateAttr($value)
    {
        return date('Y-m-d', strtotime($value));
    }

    /**
     * 关联学生档案
     */
    public function student()
    {
        return $this->belongsTo(StudentArchive::class, 'student_id', 'id');
    }

    /**
     * 关联班级
     */
    public function schoolClass()
    {
        return $this->belongsTo(ClassModel::class, 'class_id', 'id');
    }

    /**
     * 关联状态变更历史
     */
    public function statusHistory()
    {
        return $this->hasMany(StudentStatusHistory::class, 'status_id', 'id');
    }
}
