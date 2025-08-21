<?php

declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use think\facade\Request;

/**
 * 年级控制器
 */
class Grade extends BaseController
{
    /**
     * 获取年级列表
     * 
     * @return \think\Response
     */
    public function list()
    {
        // 固定年级数据
        $list = [
            ['id' => '1', 'name' => '一年级'],
            ['id' => '2', 'name' => '二年级'],
            ['id' => '3', 'name' => '三年级'],
            ['id' => '4', 'name' => '四年级'],
            ['id' => '5', 'name' => '五年级'],
            ['id' => '6', 'name' => '六年级'],
            ['id' => '7', 'name' => '初一'],
            ['id' => '8', 'name' => '初二'],
            ['id' => '9', 'name' => '初三'],
            ['id' => '10', 'name' => '高一'],
            ['id' => '11', 'name' => '高二'],
            ['id' => '12', 'name' => '高三'],
        ];

        return json([
            'code' => 0,
            'message' => 'success',
            'data' => $list,
            'request_id' => Request::instance()->id ?? uniqid()
        ]);
    }
}
