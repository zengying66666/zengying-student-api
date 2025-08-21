<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 课程模型
 */
class Course extends Model
{
    /**
     * 数据表名称
     * @var string
     */
    protected $name = 'course';

    /**
     * 自动写入时间戳
     * @var bool
     */
    protected $autoWriteTimestamp = true;

    /**
     * 创建时间字段
     * @var string
     */
    protected $createTime = 'create_time';

    /**
     * 更新时间字段
     * @var string
     */
    protected $updateTime = 'update_time';

    /**
     * 状态：禁用
     */
    const STATUS_DISABLED = 0;

    /**
     * 状态：启用
     */
    const STATUS_ENABLED = 1;

    /**
     * 课程性质：必修
     */
    const NATURE_REQUIRED = 1;

    /**
     * 课程性质：选修
     */
    const NATURE_ELECTIVE = 2;

    /**
     * 课程性质：任选
     */
    const NATURE_OPTIONAL = 3;

    /**
     * 获取状态文本
     * 
     * @param int $value 状态值
     * @param array $data 行数据
     * @return string
     */
    public function getStatusTextAttr($value, $data)
    {
        $status = isset($data['status']) ? $data['status'] : self::STATUS_ENABLED;
        $statusMap = [
            self::STATUS_DISABLED => '禁用',
            self::STATUS_ENABLED => '启用',
        ];
        return $statusMap[$status] ?? '未知';
    }

    /**
     * 获取课程性质文本
     * 
     * @param int $value 课程性质值
     * @param array $data 行数据
     * @return string
     */
    public function getNatureTextAttr($value, $data)
    {
        $nature = isset($data['nature']) ? $data['nature'] : self::NATURE_REQUIRED;
        $natureMap = [
            self::NATURE_REQUIRED => '必修',
            self::NATURE_ELECTIVE => '选修',
            self::NATURE_OPTIONAL => '任选',
        ];
        return $natureMap[$nature] ?? '未知';
    }

    /**
     * 关联年级模型
     * 
     * @return \think\model\relation\BelongsTo
     */
    public function grade()
    {
        return $this->belongsTo(Grade::class, 'grade_id');
    }

    /**
     * 关联专业模型
     * 
     * @return \think\model\relation\BelongsTo
     */
    public function major()
    {
        return $this->belongsTo(Major::class, 'major_id');
    }
}
