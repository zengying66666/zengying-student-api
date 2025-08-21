<?php

declare(strict_types=1);

namespace app\controller\student;

use app\BaseController;
use think\facade\Db;
use think\facade\Request;

/**
 * 招生专业控制器
 */
class RecruitmentMajor extends BaseController
{
    /**
     * 获取专业列表
     * 
     * @return \think\Response
     */
    public function list()
    {
        // 获取请求参数
        $applicationDirection = Request::param('application_direction', '', 'trim');

        // 构建查询
        $query = Db::table('f_major')->alias('m');

        // 应用筛选条件
        if (!empty($applicationDirection)) {
            $query = $query->where('m.Application_direction', 'like', "%{$applicationDirection}%");
        }

        // 获取专业列表
        $list = $query->field('m.id, m.Application_direction as applicationDirection, m.major_name as majorName')
            ->order('m.id ASC')
            ->select()
            ->toArray();

        // 返回结果
        return $this->success($list);
    }
}
