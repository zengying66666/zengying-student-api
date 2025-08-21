<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 小程序角色权限关联模型
 */
class AppRolePermission extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'app_role_permission';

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
     * 关联角色
     * @return \think\model\relation\BelongsTo
     */
    public function role()
    {
        return $this->belongsTo(AppRole::class, 'role_id', 'id');
    }

    /**
     * 关联权限项
     * @return \think\model\relation\BelongsTo
     */
    public function permissionItem()
    {
        return $this->belongsTo(AppPermissionItem::class, 'permission_code', 'permission_code');
    }
}
