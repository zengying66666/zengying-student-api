<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 系统角色菜单关联模型
 */
class SysRoleMenu extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'sys_role_menu';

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
