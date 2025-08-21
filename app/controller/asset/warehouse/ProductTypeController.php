<?php

declare(strict_types=1);

namespace app\controller\asset\warehouse;

use app\BaseController;
use app\model\ProductType;
use app\validate\ProductTypeValidate;
use think\exception\ValidateException;
use think\facade\Request;
use think\facade\Db;
use think\Response;

/**
 * 产品类型控制器
 */
class ProductTypeController extends BaseController
{
    /**
     * 获取产品类型列表（分页）
     *
     * @return Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('page/d', 1);
        $limit = Request::param('limit/d', 10);
        $name = Request::param('name/s', '');

        // 构建查询
        $query = ProductType::order('id', 'asc');

        // 应用筛选条件
        if (!empty($name)) {
            $query->where('name', 'like', "%{$name}%");
        }

        // 执行分页查询
        $list = $query->paginate([
            'list_rows' => $limit,
            'page' => $page,
        ])->toArray();

        // 返回结果
        return $this->success([
            'list' => $list['data'],
            'total' => $list['total']
        ]);
    }

    /**
     * 获取所有产品类型（不分页）
     *
     * @return Response
     */
    public function all()
    {
        // 获取所有产品类型
        $list = ProductType::order('id', 'asc')->select()->toArray();

        // 返回结果
        return $this->success([
            'list' => $list,
            'total' => count($list)
        ]);
    }

    /**
     * 获取产品类型详情
     *
     * @param int $id 产品类型ID
     * @return Response
     */
    public function read($id)
    {
        // 查询产品类型
        $productType = ProductType::find($id);

        if (!$productType) {
            return $this->error('产品类型不存在', null, 404);
        }

        // 返回结果
        return $this->success($productType);
    }

    /**
     * 添加产品类型
     *
     * @return Response
     */
    public function save()
    {
        // 获取请求数据
        $data = $this->getInputData('post');

        // 从JWT中获取用户信息设置添加人
        $request = Request::instance();
        if (isset($request->userInfo) && isset($request->userInfo['username'])) {
            $data['created_by'] = $request->userInfo['username'];
        } else {
            // 如果无法获取用户信息，则使用默认值
            $data['created_by'] = $data['created_by'] ?? 'system';
        }

        // 验证数据
        try {
            validate(ProductTypeValidate::class)
                ->scene('create')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 开始事务
        Db::startTrans();
        try {
            // 创建产品类型
            $productType = new ProductType();
            $productType->save($data);

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(['id' => $productType->id], '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('添加失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新产品类型
     *
     * @param int $id 产品类型ID
     * @return Response
     */
    public function update($id)
    {
        // 获取请求数据
        $data = $this->getInputData('put');
        $data['id'] = $id;

        // 验证数据
        try {
            validate(ProductTypeValidate::class)
                ->scene('update')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查产品类型是否存在
        $productType = ProductType::find($id);
        if (!$productType) {
            return $this->error('产品类型不存在', null, 404);
        }

        // 检查是否为系统固定类型（id为1或2的不允许修改）
        if ($id == ProductType::FIXED_ASSET_TYPE || $id == ProductType::CONSUMABLE_TYPE) {
            return $this->error('系统固定类型不允许修改', null, 403);
        }

        // 开始事务
        Db::startTrans();
        try {
            // 更新产品类型
            $productType->save($data);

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
     * 删除产品类型
     *
     * @param int $id 产品类型ID
     * @return Response
     */
    public function delete($id)
    {
        // 检查产品类型是否存在
        $productType = ProductType::find($id);
        if (!$productType) {
            return $this->error('产品类型不存在', null, 404);
        }

        // 检查是否为系统固定类型（id为1或2的不允许删除）
        if ($id == ProductType::FIXED_ASSET_TYPE || $id == ProductType::CONSUMABLE_TYPE) {
            return $this->error('系统固定类型不允许删除', null, 403);
        }

        // 检查是否有关联的入库、库存或出库记录
        $hasInbound = Db::name('inbound_record')->where('product_type_id', $id)->count() > 0;
        $hasInventory = Db::name('inventory_record')->where('product_type_id', $id)->count() > 0;
        $hasOutbound = Db::name('outbound_record')->where('product_type_id', $id)->count() > 0;

        if ($hasInbound || $hasInventory || $hasOutbound) {
            return $this->error('该产品类型下有关联记录，不能删除', null, 403);
        }

        // 开始事务
        Db::startTrans();
        try {
            // 删除产品类型
            $productType->delete();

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
