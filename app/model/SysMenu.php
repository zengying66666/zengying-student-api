<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 系统菜单模型
 */
class SysMenu extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'sys_menu';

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
        'order_num' => 'integer',
        'hidden' => 'integer',
        'status' => 'integer',
        'keep_alive' => 'integer',
        'always_show' => 'integer',
        'breadcrumb' => 'integer',
        'affix' => 'integer',
    ];

    /**
     * 获取该菜单的角色
     * @return \think\model\relation\BelongsToMany
     */
    public function roles()
    {
        return $this->belongsToMany(SysRole::class, SysRoleMenu::class, 'role_id', 'menu_id');
    }

    /**
     * 获取菜单的子菜单
     * @return \think\model\relation\HasMany
     */
    public function children()
    {
        return $this->hasMany(SysMenu::class, 'parent_id');
    }

    /**
     * 获取菜单的父菜单
     * @return \think\model\relation\BelongsTo
     */
    public function parent()
    {
        return $this->belongsTo(SysMenu::class, 'parent_id');
    }
}
