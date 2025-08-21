<?php

namespace app\model;

use think\Model;

class ApprovalProcess extends Model
{
    // 设置表名
    protected $name = 'approval_process';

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

    // 自动写入时间戳
    protected $autoWriteTimestamp = true;

    // 设置JSON类型字段
    protected $json = ['apply_condition'];
    protected $jsonAssoc = true;

    // 状态获取器
    public function getStatusTextAttr($value, $data)
    {
        return $data['status'] == 1 ? '启用' : '禁用';
    }

    // 是否为中层领导流程获取器
    public function getIsForLeaderTextAttr($value, $data)
    {
        return $data['is_for_leader'] == 1 ? '是' : '否';
    }

    // 关联模板
    public function template()
    {
        return $this->belongsTo(ApprovalTemplate::class, 'template_id', 'id');
    }

    // 关联节点
    public function nodes()
    {
        return $this->hasMany(ApprovalNode::class, 'process_id', 'id')
            ->order('sort', 'asc');
    }
}
