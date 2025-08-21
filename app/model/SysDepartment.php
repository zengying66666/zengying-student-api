<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 系统部门模型
 */
class SysDepartment extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'sys_department';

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
     * 获取部门的用户
     * @return \think\model\relation\HasMany
     */
    public function users()
    {
        return $this->hasMany(SysUser::class, 'department_id');
    }

    /**
     * 获取部门的子部门
     * @return \think\model\relation\HasMany
     */
    public function children()
    {
        return $this->hasMany(SysDepartment::class, 'parent_id');
    }

    /**
     * 获取部门的父部门
     * @return \think\model\relation\BelongsTo
     */
    public function parent()
    {
        return $this->belongsTo(SysDepartment::class, 'parent_id');
    }
}
