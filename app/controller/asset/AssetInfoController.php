<?php

declare(strict_types=1);

namespace app\controller\asset;

use app\BaseController;
use app\model\AssetInfo;
use app\model\Department;
use app\validate\AssetInfoValidate;
use think\exception\ValidateException;
use think\facade\Request;
use think\facade\Db;
use think\Response;
use think\App;

/**
 * 资产信息控制器
 */
class AssetInfoController extends BaseController
{
    /**
     * 当前操作人
     *
     * @var string
     */
    protected $operator;

    /**
     * 构造函数
     * 
     * @param App $app 应用实例
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        // 初始化操作人
        $request = Request::instance();
        $userInfo = $request->userInfo ?? null;
        $this->operator = $userInfo ? ($userInfo['username'] ?? '系统') : '系统';
    }

    /**
     * 获取资产信息列表
     *
     * @return Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('page/d', 1);
        $limit = Request::param('limit/d', 10);
        $name = Request::param('name/s', '');
        $departmentId = Request::param('department_id/d', null);
        $user = Request::param('user/s', '');
        $location = Request::param('location/s', '');
        $status = Request::param('status/d', null);

        // 构建查询
        $query = AssetInfo::alias('a')
            ->leftJoin('department d', 'a.department_id = d.id')
            ->field('a.*, d.name as department_name');

        // 应用筛选条件
        if (!empty($name)) {
            $query->where('a.name', 'like', "%{$name}%");
        }
        if ($departmentId !== null) {
            $query->where('a.department_id', $departmentId);
        }
        if (!empty($user)) {
            $query->where('a.user', 'like', "%{$user}%");
        }
        if (!empty($location)) {
            $query->where('a.location', 'like', "%{$location}%");
        }
        if ($status !== null) {
            $query->where('a.status', $status);
        }

        // 执行分页查询
        $list = $query->order('a.id', 'desc')
            ->paginate([
                'list_rows' => $limit,
                'page' => $page,
            ])
            ->toArray();

        // 处理状态文本和数量信息
        foreach ($list['data'] as &$item) {
            $item['status_text'] = AssetInfo::$statusTextMap[$item['status']] ?? '未知';

            // 添加状态数量信息
            $asset = AssetInfo::find($item['id']);
            if ($asset) {
                $item['quantity_info'] = $asset->getQuantitySummary();
            }
        }

        // 返回结果
        return $this->success([
            'list' => $list['data'],
            'total' => $list['total']
        ]);
    }

    /**
     * 获取资产信息详情
     *
     * @param int $id 资产ID
     * @return Response
     */
    public function read($id)
    {
        // 验证ID参数
        if (!is_numeric($id) || $id <= 0) {
            return $this->error('无效的资产ID');
        }

        // 查询资产信息
        $asset = AssetInfo::alias('a')
            ->leftJoin('department d', 'a.department_id = d.id')
            ->field('a.*, d.name as department_name')
            ->where('a.id', $id)
            ->find();

        if (!$asset) {
            return $this->error('资产信息不存在', null, 404);
        }

        // 添加状态文本
        $asset['status_text'] = $asset->status_text;

        // 添加数量状态摘要
        $asset['quantity_info'] = $asset->getQuantitySummary();

        // 返回结果
        return $this->success($asset);
    }

    /**
     * 添加资产信息
     *
     * @return Response
     */
    public function save()
    {
        // 获取请求数据
        $data = $this->getInputData('post');

        // 验证数据
        try {
            validate(AssetInfoValidate::class)
                ->scene('create')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查部门是否存在
        $department = Department::find($data['department_id']);
        if (!$department) {
            return $this->error('所选部门不存在');
        }

        // 如果未设置状态，默认为正常状态
        if (!isset($data['status'])) {
            $data['status'] = AssetInfo::STATUS_NORMAL;
        }

        // 如果未设置可用数量，默认等于总数量
        if (!isset($data['available_quantity'])) {
            $data['available_quantity'] = $data['quantity'];
        }

        // 设置初始状态数量
        $data['normal_quantity'] = $data['quantity'];
        $data['repairing_quantity'] = 0;
        $data['scrapped_quantity'] = 0;

        // 开始事务
        Db::startTrans();
        try {
            // 创建资产信息
            $asset = new AssetInfo();
            $asset->save($data);

            // 记录状态历史
            $this->recordStatusHistory(
                $asset->id,
                0, // 新建资产，之前没有状态
                $asset->status,
                '新建资产',
                null,
                null,
                $asset->quantity,
                $this->operator
            );

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(['id' => $asset->id], '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('添加失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新资产信息
     *
     * @param int $id 资产ID
     * @return Response
     */
    public function update($id)
    {
        // 验证ID参数
        if (!is_numeric($id) || $id <= 0) {
            return $this->error('无效的资产ID');
        }

        // 获取请求数据
        $data = $this->getInputData('put');
        $data['id'] = $id;

        // 验证数据
        try {
            validate(AssetInfoValidate::class)
                ->scene('update')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查资产是否存在
        $asset = AssetInfo::find($id);
        if (!$asset) {
            return $this->error('资产信息不存在', null, 404);
        }

        // 检查部门是否存在
        $department = Department::find($data['department_id']);
        if (!$department) {
            return $this->error('所选部门不存在');
        }

        // 检查是否修改总数量
        $oldQuantity = $asset->quantity;
        $newQuantity = isset($data['quantity']) ? $data['quantity'] : $oldQuantity;
        $quantityChange = $newQuantity - $oldQuantity;

        if ($quantityChange != 0) {
            // 检查数量约束
            $totalNonNormal = $asset->repairing_quantity + $asset->scrapped_quantity;
            if ($newQuantity < $totalNonNormal) {
                return $this->error("新数量不能小于当前维修中和已报废的总数({$totalNonNormal})");
            }

            // 调整正常数量
            $newNormalQuantity = $asset->normal_quantity + $quantityChange;
            $data['normal_quantity'] = $newNormalQuantity;

            // 调整可用数量
            $data['available_quantity'] = $newNormalQuantity;
        }

        // 开始事务
        Db::startTrans();
        try {
            // 更新资产信息
            $asset->save($data);

            // 如果数量变更，记录状态历史
            if ($quantityChange != 0) {
                $this->recordStatusHistory(
                    $asset->id,
                    $asset->status,
                    $asset->status,
                    '资产总数量更新',
                    null,
                    null,
                    $quantityChange,
                    $this->operator
                );
            }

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
     * 删除资产信息
     *
     * @param int $id 资产ID
     * @return Response
     */
    public function delete($id)
    {
        // 验证ID参数
        if (!is_numeric($id) || $id <= 0) {
            return $this->error('无效的资产ID');
        }

        // 检查资产是否存在
        $asset = AssetInfo::find($id);
        if (!$asset) {
            return $this->error('资产信息不存在', null, 404);
        }

        // 检查资产是否有关联的维修或报废记录
        $hasRepairRecords = Db::table('repair_record')->where('asset_id', $id)->count() > 0;
        $hasScrapRecords = Db::table('scrap_record')->where('asset_id', $id)->count() > 0;

        if ($hasRepairRecords || $hasScrapRecords) {
            return $this->error('该资产存在维修或报废记录，无法删除');
        }

        // 检查是否有非正常状态的资产
        if ($asset->repairing_quantity > 0 || $asset->scrapped_quantity > 0) {
            return $this->error('该资产有部分处于维修中或已报废状态，无法删除');
        }

        // 开始事务
        Db::startTrans();
        try {
            // 删除资产信息
            $asset->delete();

            // 删除相关的状态历史记录
            Db::table('asset_status_history')->where('asset_id', $id)->delete();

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

    /**
     * 获取资产状态历史
     *
     * @param int $assetId 资产ID
     * @return Response
     */
    public function getStatusHistory($assetId)
    {
        // 验证ID参数
        if (!is_numeric($assetId) || $assetId <= 0) {
            return $this->error('无效的资产ID');
        }

        // 检查资产是否存在
        $asset = AssetInfo::find($assetId);
        if (!$asset) {
            return $this->error('资产信息不存在', null, 404);
        }

        // 查询资产状态历史记录
        $history = Db::table('asset_status_history')
            ->where('asset_id', $assetId)
            ->order('created_at', 'desc')
            ->select();

        // 处理历史记录的状态文本
        $result = $history->map(function ($item) {
            $item['previous_status_text'] = AssetInfo::$statusTextMap[$item['previous_status']] ?? '未知';
            $item['new_status_text'] = AssetInfo::$statusTextMap[$item['new_status']] ?? '未知';
            return $item;
        });

        // 返回结果
        return $this->success($result);
    }

    /**
     * 获取资产状态选项
     *
     * @return Response
     */
    public function statusOptions()
    {
        $options = [];
        foreach (AssetInfo::$statusTextMap as $key => $value) {
            $options[] = [
                'value' => $key,
                'label' => $value
            ];
        }
        return $this->success($options);
    }

    /**
     * 初始化资产状态数量
     * 用于数据迁移或修复
     * 
     * @param int|null $id 资产ID，不传则处理所有资产
     * @return Response
     */
    public function initializeAssetQuantities($id = null)
    {
        try {
            if ($id !== null) {
                // 处理单个资产
                $asset = AssetInfo::find($id);
                if (!$asset) {
                    return $this->error('资产不存在');
                }

                $asset->initStatusQuantities();
                return $this->success(['success' => true], '资产数量状态初始化成功');
            } else {
                // 处理所有资产
                $assets = AssetInfo::select();
                foreach ($assets as $asset) {
                    $asset->initStatusQuantities();
                }

                return $this->success(['success' => true], '所有资产数量状态初始化成功');
            }
        } catch (\Exception $e) {
            return $this->error('初始化失败: ' . $e->getMessage());
        }
    }

    /**
     * 记录资产状态历史
     *
     * @param int $assetId 资产ID
     * @param int $previousStatus 之前状态
     * @param int $newStatus 新状态
     * @param string $changeReason 变更原因
     * @param int|null $relatedRecordId 相关记录ID
     * @param string|null $relatedRecordType 相关记录类型
     * @param int $changeQuantity 变更数量
     * @param string $operator 操作人
     * @return bool
     */
    protected function recordStatusHistory($assetId, $previousStatus, $newStatus, $changeReason, $relatedRecordId, $relatedRecordType, $changeQuantity, $operator)
    {
        return Db::table('asset_status_history')->insert([
            'asset_id' => $assetId,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'change_reason' => $changeReason,
            'related_record_id' => $relatedRecordId,
            'related_record_type' => $relatedRecordType,
            'change_quantity' => $changeQuantity,
            'operator' => $operator,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
}
