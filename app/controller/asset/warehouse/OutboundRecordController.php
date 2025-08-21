<?php

declare(strict_types=1);

namespace app\controller\asset\warehouse;

use app\BaseController;
use app\model\AssetInfo;
use app\model\Department;
use app\model\InventoryRecord;
use app\model\OutboundRecord;
use app\model\ProductType;
use app\validate\OutboundRecordValidate;
use think\exception\ValidateException;
use think\facade\Request;
use think\facade\Db;
use think\Response;

/**
 * 出库记录控制器
 */
class OutboundRecordController extends BaseController
{
    /**
     * 获取出库记录列表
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
        $recipient = Request::param('recipient/s', '');
        $departmentId = Request::param('department_id/d', null);

        // 构建查询
        $query = OutboundRecord::alias('o')
            ->leftJoin('product_type pt', 'o.product_type_id = pt.id')
            ->leftJoin('department d', 'o.department_id = d.id')
            ->field('o.*, pt.name as product_type_name, d.name as department_name');

        // 应用筛选条件
        if ($productTypeId !== null) {
            $query->where('o.product_type_id', $productTypeId);
        }
        if (!empty($productName)) {
            $query->where('o.product_name', 'like', "%{$productName}%");
        }
        if (!empty($recipient)) {
            $query->where('o.recipient', 'like', "%{$recipient}%");
        }
        if ($departmentId !== null) {
            $query->where('o.department_id', $departmentId);
        }

        // 执行分页查询
        $list = $query->order('o.id', 'desc')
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
     * 获取出库记录详情
     *
     * @param int $id 出库记录ID
     * @return Response
     */
    public function read($id)
    {
        // 查询出库记录
        $outbound = OutboundRecord::alias('o')
            ->leftJoin('product_type pt', 'o.product_type_id = pt.id')
            ->leftJoin('department d', 'o.department_id = d.id')
            ->field('o.*, pt.name as product_type_name, d.name as department_name')
            ->where('o.id', $id)
            ->find();

        if (!$outbound) {
            return $this->error('出库记录不存在', null, 404);
        }

        // 返回结果
        return $this->success($outbound);
    }

    /**
     * 添加出库记录
     *
     * @return Response
     */
    public function save()
    {
        // 获取请求数据
        $data = $this->getInputData('post');

        // 验证数据
        try {
            validate(OutboundRecordValidate::class)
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

        // 检查部门是否存在
        $department = Department::find($data['department_id']);
        if (!$department) {
            return $this->error('所选部门不存在');
        }

        // 检查库存是否足够
        $inventory = InventoryRecord::where([
            'product_type_id' => $data['product_type_id'],
            'product_name' => $data['product_name'],
            'product_model' => $data['product_model'],
            'specification' => $data['specification']
        ])->find();

        if (!$inventory || $inventory->quantity < $data['quantity']) {
            return $this->error('库存不足，无法出库', [
                'current_stock' => $inventory ? $inventory->quantity : 0,
                'required' => $data['quantity']
            ]);
        }

        // 开始事务
        Db::startTrans();
        try {
            // 创建出库记录
            $outbound = new OutboundRecord();
            $outbound->save($data);

            // 减少库存
            $inventory->quantity -= $data['quantity'];
            $inventory->save();

            // 如果是固定资产，需要同步到资产信息表
            if ($data['product_type_id'] == ProductType::FIXED_ASSET_TYPE) {
                // 创建资产信息
                $asset = new AssetInfo();
                $asset->save([
                    'name' => $data['product_name'],
                    'department_id' => $data['department_id'],
                    'model' => $data['product_model'],
                    'specification' => $data['specification'],
                    'quantity' => $data['quantity'],
                    'unit' => $data['unit'],
                    'location' => $data['remark'] ?? '', // 可以将备注作为存放地点
                    'user' => $data['recipient'],
                    'issue_time' => $data['receive_time'],
                    'remark' => '由仓库出库自动创建'
                ]);
            }

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(['id' => $outbound->id], '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('添加失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新出库记录
     *
     * @param int $id 出库记录ID
     * @return Response
     */
    public function update($id)
    {
        // 获取请求数据
        $data = $this->getInputData('put');
        $data['id'] = $id;

        // 验证数据
        try {
            validate(OutboundRecordValidate::class)
                ->scene('update')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询原出库记录
        $outbound = OutboundRecord::find($id);
        if (!$outbound) {
            return $this->error('出库记录不存在', null, 404);
        }

        // 检查产品类型是否存在
        $productType = ProductType::find($data['product_type_id']);
        if (!$productType) {
            return $this->error('所选产品类型不存在');
        }

        // 检查部门是否存在
        $department = Department::find($data['department_id']);
        if (!$department) {
            return $this->error('所选部门不存在');
        }

        // 获取原始出库信息，用于后续调整库存
        $oldData = $outbound->toArray();

        // 如果产品信息发生变化，需要检查库存
        if (
            $oldData['product_type_id'] != $data['product_type_id'] ||
            $oldData['product_name'] != $data['product_name'] ||
            $oldData['product_model'] != $data['product_model'] ||
            $oldData['specification'] != $data['specification'] ||
            $oldData['quantity'] != $data['quantity']
        ) {

            // 先恢复原有产品的库存
            $oldInventory = InventoryRecord::where([
                'product_type_id' => $oldData['product_type_id'],
                'product_name' => $oldData['product_name'],
                'product_model' => $oldData['product_model'],
                'specification' => $oldData['specification']
            ])->find();

            if ($oldInventory) {
                $oldInventory->quantity += $oldData['quantity'];
                $oldInventory->save();
            }

            // 检查新产品的库存是否足够
            $newInventory = InventoryRecord::where([
                'product_type_id' => $data['product_type_id'],
                'product_name' => $data['product_name'],
                'product_model' => $data['product_model'],
                'specification' => $data['specification']
            ])->find();

            if (!$newInventory || $newInventory->quantity < $data['quantity']) {
                // 如果不够，需要回滚刚才恢复的库存
                if ($oldInventory) {
                    $oldInventory->quantity -= $oldData['quantity'];
                    $oldInventory->save();
                }
                return $this->error('新产品库存不足，无法更新', [
                    'current_stock' => $newInventory ? $newInventory->quantity : 0,
                    'required' => $data['quantity']
                ]);
            }
        }

        // 开始事务
        Db::startTrans();
        try {
            // 如果产品信息发生变化，需要调整库存
            if (
                $oldData['product_type_id'] != $data['product_type_id'] ||
                $oldData['product_name'] != $data['product_name'] ||
                $oldData['product_model'] != $data['product_model'] ||
                $oldData['specification'] != $data['specification'] ||
                $oldData['quantity'] != $data['quantity']
            ) {

                // 恢复原有产品的库存（前面已经做过检查，这里可以直接操作）
                $oldInventory = InventoryRecord::where([
                    'product_type_id' => $oldData['product_type_id'],
                    'product_name' => $oldData['product_name'],
                    'product_model' => $oldData['product_model'],
                    'specification' => $oldData['specification']
                ])->find();

                if ($oldInventory) {
                    $oldInventory->quantity += $oldData['quantity'];
                    $oldInventory->save();
                }

                // 减少新产品的库存
                $newInventory = InventoryRecord::where([
                    'product_type_id' => $data['product_type_id'],
                    'product_name' => $data['product_name'],
                    'product_model' => $data['product_model'],
                    'specification' => $data['specification']
                ])->find();

                if ($newInventory) {
                    $newInventory->quantity -= $data['quantity'];
                    $newInventory->save();
                }

                // 如果涉及固定资产的变化，可能需要同步到资产信息
                if ($oldData['product_type_id'] == ProductType::FIXED_ASSET_TYPE) {
                    // 这里可以根据业务需求决定是否删除原资产信息或者进行其他处理
                    // 在实际业务中，可能需要记录资产变更日志而不是直接删除
                }

                if ($data['product_type_id'] == ProductType::FIXED_ASSET_TYPE) {
                    // 创建新的资产信息
                    $asset = new AssetInfo();
                    $asset->save([
                        'name' => $data['product_name'],
                        'department_id' => $data['department_id'],
                        'model' => $data['product_model'],
                        'specification' => $data['specification'],
                        'quantity' => $data['quantity'],
                        'unit' => $data['unit'],
                        'location' => $data['remark'] ?? '',
                        'user' => $data['recipient'],
                        'issue_time' => $data['receive_time'],
                        'remark' => '由仓库出库记录更新自动创建'
                    ]);
                }
            }

            // 更新出库记录
            $outbound->save($data);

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
     * 删除出库记录
     *
     * @param int $id 出库记录ID
     * @return Response
     */
    public function delete($id)
    {
        // 查询出库记录
        $outbound = OutboundRecord::find($id);
        if (!$outbound) {
            return $this->error('出库记录不存在', null, 404);
        }

        // 获取出库记录信息，用于后续调整库存
        $data = $outbound->toArray();

        // 开始事务
        Db::startTrans();
        try {
            // 查找对应的库存记录并增加数量
            $inventory = InventoryRecord::where([
                'product_type_id' => $data['product_type_id'],
                'product_name' => $data['product_name'],
                'product_model' => $data['product_model'],
                'specification' => $data['specification']
            ])->find();

            if ($inventory) {
                $inventory->quantity += $data['quantity'];
                $inventory->save();
            } else {
                // 如果库存记录不存在，则创建
                $inventory = new InventoryRecord([
                    'product_type_id' => $data['product_type_id'],
                    'product_name' => $data['product_name'],
                    'product_model' => $data['product_model'],
                    'specification' => $data['specification'],
                    'quantity' => $data['quantity'],
                    'unit' => $data['unit'],
                    'remark' => '由删除出库记录自动恢复'
                ]);
                $inventory->save();
            }

            // 删除出库记录
            $outbound->delete();

            // 如果是固定资产，可能需要处理资产信息
            // 注意：删除出库记录时通常不会自动删除已创建的资产信息，因为资产可能已经在使用中
            // 这里可以根据业务需求决定是否做其他处理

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
