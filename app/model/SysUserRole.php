<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 系统用户角色关联模型
 */
class SysUserRole extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'sys_user_role';

    /**
     * 主键
     * @var string
     */
    protected $pk = 'id';

    /**
     * 自动写入时间戳
     * @var bool
     */
    protected $autoWriteTimestamp = false;
}
