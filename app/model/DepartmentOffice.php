<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 部门科室模型
 */
class DepartmentOffice extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'department_office';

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
     * 状态常量
     */
    const STATUS_DISABLED = 0; // 禁用
    const STATUS_ENABLED = 1;  // 启用

    /**
     * 状态文本映射
     * @var array
     */
    public static $statusTextMap = [
        self::STATUS_DISABLED => '禁用',
        self::STATUS_ENABLED => '启用'
    ];

    /**
     * 获取状态文本
     * @param int $value
     * @param array $data
     * @return string
     */
    public function getStatusTextAttr($value, $data)
    {
        $status = $data['status'] ?? self::STATUS_ENABLED;
        return self::$statusTextMap[$status] ?? '未知';
    }

    /**
     * 获取科室所属部门
     * @return \think\model\relation\BelongsTo
     */
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * 获取科室的人员
     * @return \think\model\relation\HasMany
     */
    public function staff()
    {
        return $this->hasMany(DepartmentStaff::class, 'office_id');
    }
}
