<?php

declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\model\ClassModel as SchoolClass;
use think\facade\Request;

/**
 * 班级控制器
 */
class ClassController extends BaseController
{
    /**
     * 获取班级列表
     * 
     * @return \think\Response
     */
    public function list()
    {
        // 查询所有班级
        $list = SchoolClass::field('id, class_name')
            ->order('id ASC')
            ->select();

        return json([
            'code' => 0,
            'message' => 'success',
            'data' => $list,
            'request_id' => Request::instance()->id ?? uniqid()
        ]);
    }
}
