<?php

namespace app\model;

use think\Model;

class ClassInfo extends Model
{
    // 设置表名
    protected $name = 'class_info';

    // 自动写入时间戳
    protected $autoWriteTimestamp = true;
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    // 关联年级
    public function grade()
    {
        return $this->belongsTo(GradeInfo::class, 'grade_id', 'id');
    }

    // 关联学生
    public function students()
    {
        return $this->hasMany(StudentArchive::class, 'class_id', 'id');
    }
}
