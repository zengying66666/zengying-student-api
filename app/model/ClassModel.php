<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 班级模型
 */
class ClassModel extends Model
{
    /**
     * 数据表名称
     * @var string
     */
    protected $name = 'class';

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
