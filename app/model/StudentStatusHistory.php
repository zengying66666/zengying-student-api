<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 学籍状态变更历史模型
 */
class StudentStatusHistory extends Model
{
    // 设置表名
    protected $name = 'student_status_history';

    // 自动时间戳
    protected $autoWriteTimestamp = true;

    // 只有创建时间
    protected $updateTime = false;

    // 设置字段信息
    protected $schema = [
        'id'           => 'int',
        'status_id'    => 'int',
        'student_id'   => 'int',
        'old_status'   => 'int',
        'new_status'   => 'int',
        'change_date'  => 'date',
        'reason'       => 'string',
        'created_at'   => 'datetime',
        'created_by'   => 'string',
    ];

    /**
     * 获取旧状态文本
     */
    public function getOldStatusTextAttr()
    {
        return StudentStatus::$statusTextMap[$this->old_status] ?? '未知状态';
    }

    /**
     * 获取新状态文本
     */
    public function getNewStatusTextAttr()
    {
        return StudentStatus::$statusTextMap[$this->new_status] ?? '未知状态';
    }

    /**
     * 获取变更日期
     */
    public function getChangeDateAttr($value)
    {
        return date('Y-m-d', strtotime($value));
    }

    /**
     * 关联学籍信息
     */
    public function studentStatus()
    {
        return $this->belongsTo(StudentStatus::class, 'status_id', 'id');
    }

    /**
     * 关联学生档案
     */
    public function student()
    {
        return $this->belongsTo(StudentArchive::class, 'student_id', 'id');
    }
}
