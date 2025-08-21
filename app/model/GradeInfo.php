<?php

namespace app\model;

use think\Model;

class GradeInfo extends Model
{
    // 设置表名
    protected $name = 'grade_info';

    // 自动写入时间戳
    protected $autoWriteTimestamp = true;
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    // 关联班级
    public function classes()
    {
        return $this->hasMany(ClassInfo::class, 'grade_id', 'id');
    }
}
