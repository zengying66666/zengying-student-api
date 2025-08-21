<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 小程序权限项模型
 */
class AppPermissionItem extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'app_permission_item';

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
     * 状态：禁用
     */
    const STATUS_DISABLED = 0;

    /**
     * 状态：启用
     */
    const STATUS_ENABLED = 1;

    /**
     * 状态文本映射
     * @var array
     */
    public static $statusTextMap = [
        self::STATUS_DISABLED => '禁用',
        self::STATUS_ENABLED => '启用'
    ];

    /**
     * 关联角色权限表
     * @return \think\model\relation\HasMany
     */
    public function rolePermissions()
    {
        return $this->hasMany(AppRolePermission::class, 'permission_code', 'permission_code');
    }
}
