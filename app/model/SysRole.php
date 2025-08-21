<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 系统角色模型
 */
class SysRole extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'sys_role';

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
     * 状态获取器
     * @param mixed $value 当前值
     * @param array $data 数据
     * @return string 状态文本
     */
    public function getStatusTextAttr($value, $data)
    {
        return $data['status'] == 1 ? '启用' : '禁用';
    }

    /**
     * 获取角色的用户
     * @return \think\model\relation\BelongsToMany
     */
    public function users()
    {
        return $this->belongsToMany(SysUser::class, \app\model\SysUserRole::class, 'user_id', 'role_id');
    }

    /**
     * 获取角色的菜单
     * @return \think\model\relation\BelongsToMany
     */
    public function menus()
    {
        return $this->belongsToMany(SysMenu::class, SysRoleMenu::class, 'menu_id', 'role_id');
    }

    /**
     * 获取角色的权限
     * @return \think\model\relation\BelongsToMany
     */
    public function permissions()
    {
        return $this->belongsToMany(SysPermission::class, SysRolePermission::class, 'permission_id', 'role_id');
    }
}
