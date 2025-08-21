<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 学生档案操作日志模型
 */
class StudentArchiveLog extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'student_archive_log';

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
     * @var string | bool
     */
    protected $updateTime = false;

    /**
     * 学生关联
     * @return \think\model\relation\BelongsTo
     */
    public function student()
    {
        return $this->belongsTo(StudentArchive::class, 'student_id');
    }
}
