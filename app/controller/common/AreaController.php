<?php

declare(strict_types=1);

namespace app\controller\common;

use app\BaseController;
use think\facade\Db;
use think\facade\Request;

/**
 * 地区控制器
 */
class AreaController extends BaseController
{
    /**
     * 获取地区列表
     * 
     * @return \think\Response
     */
    public function list()
    {
        // 获取请求参数
        $parentId = Request::param('parent_id', 0, 'intval');

        // 构建查询
        $query = Db::table('area');

        // 如果有父级ID，则查询该父级下的子区域
        if ($parentId > 0) {
            $query = $query->where('parentid', $parentId);
        } else {
            // 否则查询顶级区域（省份）
            $query = $query->where('level', 1);
        }

        // 获取地区列表
        $list = $query->field('id, areaname, parentid, level, shortname, lng, lat, position, sort')
            ->order('sort ASC, id ASC')
            ->select()
            ->toArray();

        // 返回结果
        return $this->success($list);
    }

    /**
     * 获取地区树
     * 
     * @return \think\Response
     */
    public function tree()
    {
        // 获取请求参数
        $level = Request::param('level', 3, 'intval');

        // 限制最大层级
        if ($level > 4) {
            $level = 4;
        }

        // 获取所有需要的地区
        $areas = Db::table('area')
            ->where('level', '<=', $level)
            ->field('id, areaname, parentid, level, shortname, position, sort')
            ->order('sort ASC, id ASC')
            ->select()
            ->toArray();

        // 构建树形结构
        $tree = $this->buildAreaTree($areas, 0);

        // 返回结果
        return $this->success($tree);
    }

    /**
     * 构建地区树
     * 
     * @param array $areas 地区数据
     * @param int $parentId 父级ID
     * @return array 树形结构
     */
    private function buildAreaTree($areas, $parentId)
    {
        $tree = [];

        foreach ($areas as $area) {
            if ($area['parentid'] == $parentId) {
                $children = $this->buildAreaTree($areas, $area['id']);

                if (!empty($children)) {
                    $area['children'] = $children;
                }

                $tree[] = $area;
            }
        }

        return $tree;
    }
}
