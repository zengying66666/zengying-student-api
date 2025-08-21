<?php

declare(strict_types=1);

namespace app\controller\asset\warehouse;

use app\BaseController;
use app\model\InboundRecord;
use app\model\InventoryRecord;
use app\model\ProductType;
use app\validate\InboundRecordValidate;
use think\exception\ValidateException;
use think\facade\Request;
use think\facade\Db;
use think\Response;

/**
 * 入库记录控制器
 */
class InboundRecordController extends BaseController
{
    /**
     * 获取入库记录列表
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
        $purchaser = Request::param('purchaser/s', '');

        // 构建查询
        $query = InboundRecord::alias('i')
            ->leftJoin('product_type pt', 'i.product_type_id = pt.id')
            ->field('i.*, pt.name as product_type_name');

        // 应用筛选条件
        if ($productTypeId !== null) {
            $query->where('i.product_type_id', $productTypeId);
        }
        if (!empty($productName)) {
            $query->where('i.product_name', 'like', "%{$productName}%");
        }
        if (!empty($purchaser)) {
            $query->where('i.purchaser', 'like', "%{$purchaser}%");
        }

        // 执行分页查询
        $list = $query->order('i.id', 'desc')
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
     * 获取入库记录详情
     *
     * @param int $id 入库记录ID
     * @return Response
     */
    public function read($id)
    {
        // 查询入库记录
        $inbound = InboundRecord::alias('i')
            ->leftJoin('product_type pt', 'i.product_type_id = pt.id')
            ->field('i.*, pt.name as product_type_name')
            ->where('i.id', $id)
            ->find();

        if (!$inbound) {
            return $this->error('入库记录不存在', null, 404);
        }

        // 返回结果
        return $this->success($inbound);
    }

    /**
     * 添加入库记录
     *
     * @return Response
     */
    public function save()
    {
        // 获取请求数据
        $data = $this->getInputData('post');

        // 验证数据
        try {
            validate(InboundRecordValidate::class)
                ->scene('create')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查产品类型是否存在
        $productType = ProductType::find($data['product_type_id']);
        if (!$productType) {
            return $this->error('所选产品类型不存在');
        }

        // 开始事务
        Db::startTrans();
        try {
            // 创建入库记录
            $inbound = new InboundRecord();
            $inbound->save($data);

            // 添加或更新库存记录
            InventoryRecord::findOrCreate([
                'product_type_id' => $data['product_type_id'],
                'product_name' => $data['product_name'],
                'product_model' => $data['product_model'],
                'specification' => $data['specification'],
                'quantity' => $data['quantity'],
                'unit' => $data['unit'],
                'remark' => $data['remark'] ?? ''
            ]);

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(['id' => $inbound->id], '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('添加失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新入库记录
     *
     * @param int $id 入库记录ID
     * @return Response
     */
    public function update($id)
    {
        // 获取请求数据
        $data = $this->getInputData('put');
        $data['id'] = $id;

        // 验证数据
        try {
            validate(InboundRecordValidate::class)
                ->scene('update')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询原入库记录
        $inbound = InboundRecord::find($id);
        if (!$inbound) {
            return $this->error('入库记录不存在', null, 404);
        }

        // 检查产品类型是否存在
        $productType = ProductType::find($data['product_type_id']);
        if (!$productType) {
            return $this->error('所选产品类型不存在');
        }

        // 获取原始库存信息，用于后续调整库存
        $oldData = $inbound->toArray();

        // 开始事务
        Db::startTrans();
        try {
            // 先调整原有产品的库存（减少）
            $oldInventory = InventoryRecord::where([
                'product_type_id' => $oldData['product_type_id'],
                'product_name' => $oldData['product_name'],
                'product_model' => $oldData['product_model'],
                'specification' => $oldData['specification']
            ])->find();

            if ($oldInventory) {
                $oldInventory->quantity -= $oldData['quantity'];
                // 如果库存变为0或负数，则设置为0（避免异常情况）
                if ($oldInventory->quantity <= 0) {
                    $oldInventory->quantity = 0;
                }
                $oldInventory->save();
            }

            // 更新入库记录
            $inbound->save($data);

            // 添加或更新新产品的库存
            InventoryRecord::findOrCreate([
                'product_type_id' => $data['product_type_id'],
                'product_name' => $data['product_name'],
                'product_model' => $data['product_model'],
                'specification' => $data['specification'],
                'quantity' => $data['quantity'],
                'unit' => $data['unit'],
                'remark' => $data['remark'] ?? ''
            ]);

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(['success' => true], '更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('更新失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 删除入库记录
     *
     * @param int $id 入库记录ID
     * @return Response
     */
    public function delete($id)
    {
        // 查询入库记录
        $inbound = InboundRecord::find($id);
        if (!$inbound) {
            return $this->error('入库记录不存在', null, 404);
        }

        // 获取入库记录信息，用于后续调整库存
        $data = $inbound->toArray();

        // 开始事务
        Db::startTrans();
        try {
            // 查找对应的库存记录并减少数量
            $inventory = InventoryRecord::where([
                'product_type_id' => $data['product_type_id'],
                'product_name' => $data['product_name'],
                'product_model' => $data['product_model'],
                'specification' => $data['specification']
            ])->find();

            if ($inventory) {
                $inventory->quantity -= $data['quantity'];
                // 如果库存变为0或负数，则设置为0（避免异常情况）
                if ($inventory->quantity <= 0) {
                    $inventory->quantity = 0;
                }
                $inventory->save();
            }

            // 删除入库记录
            $inbound->delete();

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(null, '删除成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('删除失败: ' . $e->getMessage(), null, 500);
        }
    }
}
