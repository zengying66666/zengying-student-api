<?php

namespace app\model;

use think\Model;

class OperationLog extends Model
{
    // 设置表名
    protected $name = 'operation_log';

    // 自动写入时间戳
    protected $autoWriteTimestamp = false;

    // 关联学生
    public function student()
    {
        return $this->belongsTo(StudentArchive::class, 'student_id', 'id');
    }
}
