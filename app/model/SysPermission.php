<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 系统权限模型
 */
class SysPermission extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'sys_permission';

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
     * 字段类型转换
     * @var array
     */
    protected $type = [
        'id' => 'integer',
        'parent_id' => 'integer',
        'type' => 'integer',
        'module_id' => 'integer',
        'menu_id' => 'integer',
        'status' => 'integer',
    ];

    /**
     * 获取权限对应的角色
     * @return \think\model\relation\BelongsToMany
     */
    public function roles()
    {
        return $this->belongsToMany(SysRole::class, SysRolePermission::class, 'role_id', 'permission_id');
    }

    /**
     * 获取权限对应的菜单
     * @return \think\model\relation\BelongsTo
     */
    public function menu()
    {
        return $this->belongsTo(SysMenu::class, 'menu_id');
    }

    /**
     * 获取权限的父权限
     * @return \think\model\relation\BelongsTo
     */
    public function parent()
    {
        return $this->belongsTo(SysPermission::class, 'parent_id');
    }

    /**
     * 获取权限的子权限
     * @return \think\model\relation\HasMany
     */
    public function children()
    {
        return $this->hasMany(SysPermission::class, 'parent_id');
    }
}
