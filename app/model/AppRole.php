<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 小程序角色模型
 */
class AppRole extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'app_role';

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
     * 获取状态文本
     * @param int $value
     * @param array $data
     * @return string
     */
    public function getStatusTextAttr($value, $data)
    {
        $status = $data['status'] ?? self::STATUS_ENABLED;
        return $status == self::STATUS_ENABLED ? '启用' : '禁用';
    }

    /**
     * 关联用户
     * @return \think\model\relation\BelongsToMany
     */
    public function users()
    {
        return $this->belongsToMany(Appuser::class, 'app_user_role', 'appuser_id', 'role_id');
    }

    /**
     * 关联权限
     * @return \think\model\relation\HasMany
     */
    public function permissions()
    {
        return $this->hasMany(AppRolePermission::class, 'role_id', 'id');
    }
}
