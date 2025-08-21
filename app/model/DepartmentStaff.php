<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 部门人员模型
 */
class DepartmentStaff extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'department_staff';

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
    const STATUS_LEAVE = 0;  // 离职
    const STATUS_ACTIVE = 1; // 在职

    /**
     * 状态文本映射
     * @var array
     */
    public static $statusTextMap = [
        self::STATUS_LEAVE => '离职',
        self::STATUS_ACTIVE => '在职'
    ];

    /**
     * 获取状态文本
     * @param int $value
     * @param array $data
     * @return string
     */
    public function getStatusTextAttr($value, $data)
    {
        $status = $data['status'] ?? self::STATUS_ACTIVE;
        return self::$statusTextMap[$status] ?? '未知';
    }

    /**
     * 获取人员所属部门
     * @return \think\model\relation\BelongsTo
     */
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * 获取人员所属科室
     * @return \think\model\relation\BelongsTo
     */
    public function office()
    {
        return $this->belongsTo(DepartmentOffice::class, 'office_id');
    }
}
