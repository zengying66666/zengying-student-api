<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 费用类型模型
 */
class FeeType extends Model
{
    // 设置表名
    protected $name = 'fee_type';

    // 设置字段信息
    protected $schema = [
        'id'          => 'int',
        'name'        => 'string',
        'creator'     => 'string',
        'create_time' => 'datetime',
        'is_deleted'  => 'int',
    ];

    // 自动写入时间戳
    protected $autoWriteTimestamp = true;
    protected $createTime = 'create_time';
    protected $updateTime = false;

    /**
     * 逻辑删除
     */
    public function softDelete()
    {
        return $this->save(['is_deleted' => 1]);
    }
}
