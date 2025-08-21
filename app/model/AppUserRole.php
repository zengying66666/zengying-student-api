<?php

declare(strict_types=1);

namespace app\model;

use think\model\Pivot;

/**
 * 小程序用户角色关联模型
 */
class AppUserRole extends Pivot
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'app_user_role';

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
     * 关联用户
     * @return \think\model\relation\BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(Appuser::class, 'appuser_id', 'id');
    }

    /**
     * 关联角色
     * @return \think\model\relation\BelongsTo
     */
    public function role()
    {
        return $this->belongsTo(AppRole::class, 'role_id', 'id');
    }
}
