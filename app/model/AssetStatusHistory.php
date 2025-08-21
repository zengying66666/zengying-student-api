<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 资产状态历史模型
 */
class AssetStatusHistory extends Model
{
    // 设置表名
    protected $name = 'asset_status_history';

    // 设置主键
    protected $pk = 'id';

    // 自动写入时间戳
    protected $autoWriteTimestamp = true;

    // 定义时间戳字段名
    protected $createTime = 'created_at';
    protected $updateTime = false;

    /**
     * 获取关联的资产信息
     */
    public function asset()
    {
        return $this->belongsTo(AssetInfo::class, 'asset_id', 'id');
    }

    /**
     * 获取关联的维修记录
     */
    public function repairRecord()
    {
        if ($this->related_record_type == 'repair') {
            return $this->belongsTo(RepairRecord::class, 'related_record_id', 'id');
        }
        return null;
    }

    /**
     * 获取关联的报废记录
     */
    public function scrapRecord()
    {
        if ($this->related_record_type == 'scrap') {
            return $this->belongsTo(ScrapRecord::class, 'related_record_id', 'id');
        }
        return null;
    }
}
