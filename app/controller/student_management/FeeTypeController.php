<?php

declare(strict_types=1);

namespace app\controller\student_management;

use app\BaseController;
use app\model\FeeType;
use think\facade\Request;

/**
 * 费用类型控制器
 */
class FeeTypeController extends BaseController
{
    /**
     * 获取费用类型选项列表，用于下拉框
     *
     * @return \think\Response
     */
    public function options()
    {
        // 查询所有未删除的费用类型
        $feeTypes = FeeType::where('is_deleted', 0)
            ->field('id, name as typeName, description')
            ->order('id ASC')
            ->select()
            ->toArray();

        return $this->success([
            'data' => $feeTypes
        ]);
    }
}
