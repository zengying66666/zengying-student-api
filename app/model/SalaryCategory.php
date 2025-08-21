<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 工资级别模型
 */
class SalaryCategory extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'salary_category';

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
    protected $createTime = 'create_time';

    /**
     * 更新时间字段
     * @var string
     */
    protected $updateTime = 'update_time';

    /**
     * 获取工资类别下的教职工
     * @return \think\model\relation\HasMany
     */
    public function staffs()
    {
        return $this->hasMany(StaffArchive::class, 'salary_category_id');
    }
}
