<?php

declare(strict_types=1);

namespace app\controller\asset\warehouse;

use app\BaseController;
use app\model\InventoryRecord;
use app\model\ProductType;
use think\facade\Request;
use think\Response;

/**
 * 库存记录控制器
 */
class InventoryRecordController extends BaseController
{
    /**
     * 获取库存记录列表
     *
     * @return Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('page/d', 1);
        $limit = Request::param('limit/d', 10);
        $productTypeId = Request::param('product_type_id/d', null);
        $productName = Request::param('product_name/s', '');

        // 构建查询
        $query = InventoryRecord::alias('i')
            ->leftJoin('product_type pt', 'i.product_type_id = pt.id')
            ->field('i.*, pt.name as product_type_name');

        // 应用筛选条件
        if ($productTypeId !== null) {
            $query->where('i.product_type_id', $productTypeId);
        }
        if (!empty($productName)) {
            $query->where('i.product_name', 'like', "%{$productName}%");
        }

        // 执行分页查询
        $list = $query->order('i.id', 'asc')
            ->paginate([
                'list_rows' => $limit,
                'page' => $page,
            ])
            ->toArray();

        // 返回结果
        return $this->success([
            'list' => $list['data'],
            'total' => $list['total']
        ]);
    }

    /**
     * 获取库存记录详情
     *
     * @param int $id 库存记录ID
     * @return Response
     */
    public function read($id)
    {
        // 查询库存记录
        $inventory = InventoryRecord::alias('i')
            ->leftJoin('product_type pt', 'i.product_type_id = pt.id')
            ->field('i.*, pt.name as product_type_name')
            ->where('i.id', $id)
            ->find();

        if (!$inventory) {
            return $this->error('库存记录不存在', null, 404);
        }

        // 返回结果
        return $this->success($inventory);
    }

    /**
     * 获取产品库存记录（用于出库前检查库存）
     *
     * @return Response
     */
    public function checkStock()
    {
        // 获取请求参数
        $productTypeId = Request::param('product_type_id/d');
        $productName = Request::param('product_name/s');
        $productModel = Request::param('product_model/s');
        $specification = Request::param('specification/s');
        $quantity = Request::param('quantity/d', 1);

        // 检查必要参数
        if (empty($productTypeId) || empty($productName) || empty($productModel) || empty($specification)) {
            return $this->error('请提供完整的产品信息');
        }

        // 查询库存记录
        $inventory = InventoryRecord::where([
            'product_type_id' => $productTypeId,
            'product_name' => $productName,
            'product_model' => $productModel,
            'specification' => $specification
        ])->find();

        // 检查库存是否存在且足够
        if (!$inventory) {
            return $this->error('该产品库存不存在', ['exists' => false, 'enough' => false]);
        }

        $enough = $inventory->quantity >= $quantity;

        // 返回结果
        return $this->success([
            'exists' => true,
            'enough' => $enough,
            'stock' => $inventory->quantity,
            'unit' => $inventory->unit
        ]);
    }

    /**
     * 获取库存物品下拉列表
     * 
     * @return Response
     */
    public function dropdown()
    {
        // 获取请求参数
        $productTypeId = Request::param('product_type_id/d', null);
        $keyword = Request::param('keyword/s', '');

        // 构建查询
        $query = InventoryRecord::alias('i')
            ->leftJoin('product_type pt', 'i.product_type_id = pt.id')
            ->field('i.*, pt.name as product_type_name')
            ->where('i.quantity', '>', 0); // 只返回有库存的物品

        // 应用筛选条件
        if ($productTypeId !== null) {
            $query->where('i.product_type_id', $productTypeId);
        }

        // 关键词搜索（产品名称、型号或规格）
        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                $q->whereOr('i.product_name', 'like', "%{$keyword}%")
                    ->whereOr('i.product_model', 'like', "%{$keyword}%")
                    ->whereOr('i.specification', 'like', "%{$keyword}%");
            });
        }

        // 执行查询（不分页，直接获取所有结果）
        $list = $query->order('i.product_name', 'asc')
            ->select()
            ->toArray();

        // 返回结果
        return $this->success([
            'list' => $list
        ]);
    }
}
