<?php

declare(strict_types=1);

namespace app\controller\asset;

use app\BaseController;
use app\model\AssetInfo;
use app\model\RepairRecord;
use app\validate\RepairRecordValidate;
use think\exception\ValidateException;
use think\facade\Request;
use think\facade\Db;
use think\Response;
use think\App;

/**
 * 维修记录控制器
 */
class RepairRecordController extends BaseController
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
     * 获取资产的维修记录
     *
     * @param int $assetId 资产ID
     * @return Response
     */
    public function getAssetRepairs($assetId)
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

        // 查询维修记录
        $repairs = RepairRecord::where('asset_id', $assetId)
            ->order('repair_time', 'desc')
            ->select()
            ->each(function ($item) {
                $item['status_text'] = RepairRecord::$statusTextMap[$item['status']] ?? '未知';
                return $item;
            });

        // 返回结果
        return $this->success($repairs);
    }

    /**
     * 获取所有维修记录（带分页和筛选）
     *
     * @return Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('page/d', 1);
        $limit = Request::param('limit/d', 10);
        $assetId = Request::param('asset_id/d', null);
        $repairTimeStart = Request::param('repair_time_start/s', '');
        $repairTimeEnd = Request::param('repair_time_end/s', '');
        $repairContent = Request::param('repair_content/s', '');
        $status = Request::param('status/d', null);

        // 构建查询
        $query = RepairRecord::alias('r')
            ->leftJoin('asset_info a', 'r.asset_id = a.id')
            ->field('r.*, a.name as asset_name');

        // 应用筛选条件
        if ($assetId !== null) {
            $query->where('r.asset_id', $assetId);
        }
        if (!empty($repairTimeStart)) {
            $query->where('r.repair_time', '>=', $repairTimeStart);
        }
        if (!empty($repairTimeEnd)) {
            $query->where('r.repair_time', '<=', $repairTimeEnd);
        }
        if (!empty($repairContent)) {
            $query->where('r.repair_content', 'like', "%{$repairContent}%");
        }
        if ($status !== null) {
            $query->where('r.status', $status);
        }

        // 执行分页查询
        $list = $query->order('r.repair_time', 'desc')
            ->paginate([
                'list_rows' => $limit,
                'page' => $page,
            ])
            ->toArray();

        // 添加状态文本
        foreach ($list['data'] as &$item) {
            $item['status_text'] = RepairRecord::$statusTextMap[$item['status']] ?? '未知';
        }

        // 返回结果
        return $this->success([
            'list' => $list['data'],
            'total' => $list['total']
        ]);
    }

    /**
     * 添加维修记录
     *
     * @return Response
     */
    public function save()
    {
        // 获取请求数据
        $data = $this->getInputData('post');

        // 验证数据
        try {
            validate(RepairRecordValidate::class)
                ->scene('create')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查资产是否存在
        $asset = AssetInfo::find($data['asset_id']);
        if (!$asset) {
            return $this->error('所选资产不存在');
        }

        // 检查可用数量是否足够
        if (!isset($data['repair_quantity'])) {
            $data['repair_quantity'] = 1; // 默认维修1个
        }

        // 如果未设置状态，默认为维修中
        if (!isset($data['status'])) {
            $data['status'] = RepairRecord::STATUS_REPAIRING;
        }

        // 开始事务
        Db::startTrans();
        try {
            // 创建维修记录
            $repair = new RepairRecord();
            $repair->save($data);

            // 处理资产状态
            if ($data['status'] == RepairRecord::STATUS_REPAIRING) {
                try {
                    // 增加资产维修数量
                    $asset->addRepairingQuantity($data['repair_quantity']);

                    // 记录状态历史
                    $this->recordAssetStatusHistory(
                        $asset->id,
                        $asset->status,
                        $asset->status,
                        '添加维修记录',
                        $repair->id,
                        'repair',
                        $data['repair_quantity'],
                        $this->operator
                    );
                } catch (\Exception $e) {
                    throw new \Exception('处理资产状态失败: ' . $e->getMessage());
                }
            }

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(['id' => $repair->id], '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('添加失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 获取维修记录详情
     *
     * @param int $id 维修记录ID
     * @return Response
     */
    public function read($id)
    {
        // 验证ID参数
        if (!is_numeric($id) || $id <= 0) {
            return $this->error('无效的维修记录ID');
        }

        // 查询维修记录
        $repair = RepairRecord::alias('r')
            ->leftJoin('asset_info a', 'r.asset_id = a.id')
            ->field('r.*, a.name as asset_name')
            ->where('r.id', $id)
            ->find();

        if (!$repair) {
            return $this->error('维修记录不存在', null, 404);
        }

        // 添加状态文本
        $repair['status_text'] = $repair->status_text;

        // 获取资产状态数量信息
        $asset = AssetInfo::find($repair->asset_id);
        if ($asset) {
            $repair['asset_quantity_info'] = $asset->getQuantitySummary();
        }

        // 返回结果
        return $this->success($repair);
    }

    /**
     * 更新维修记录
     *
     * @param int $id 维修记录ID
     * @return Response
     */
    public function update($id)
    {
        // 验证ID参数
        if (!is_numeric($id) || $id <= 0) {
            return $this->error('无效的维修记录ID');
        }

        // 获取请求数据
        $data = $this->getInputData('put');
        $data['id'] = $id;

        // 验证数据
        try {
            validate(RepairRecordValidate::class)
                ->scene('update')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查维修记录是否存在
        $repair = RepairRecord::find($id);
        if (!$repair) {
            return $this->error('维修记录不存在', null, 404);
        }

        // 检查资产是否存在
        $asset = AssetInfo::find($data['asset_id']);
        if (!$asset) {
            return $this->error('所选资产不存在');
        }

        // 记录原始状态和数量
        $oldStatus = $repair->status;
        $oldQuantity = $repair->repair_quantity;
        $newQuantity = $data['repair_quantity'];
        $quantityDiff = $newQuantity - $oldQuantity;
        $statusChanged = isset($data['status']) && ($oldStatus != $data['status']);

        // 开始事务
        Db::startTrans();
        try {
            // 1. 处理状态变化
            if ($statusChanged) {
                $newStatus = $data['status'];

                // 如果原来是维修中
                if ($oldStatus == RepairRecord::STATUS_REPAIRING) {
                    // 减少维修中数量
                    $asset->reduceRepairingQuantity($oldQuantity);

                    if ($newStatus == RepairRecord::STATUS_REPAIRED) {
                        // 增加正常数量(已在上面的方法中处理)
                    } else if ($newStatus == RepairRecord::STATUS_UNREPAIRABLE) {
                        // 增加报废数量
                        $asset->addScrappedQuantity($oldQuantity, true);
                    }
                }
                // 其他状态转换情况可以按需添加
            }
            // 2. 处理数量变化(仅当状态未变且是维修中状态)
            else if ($quantityDiff != 0 && $repair->status == RepairRecord::STATUS_REPAIRING) {
                if ($quantityDiff > 0) {
                    // 增加维修数量
                    $asset->addRepairingQuantity($quantityDiff);
                } else {
                    // 减少维修数量
                    $asset->reduceRepairingQuantity(abs($quantityDiff));
                }
            }

            // 3. 更新维修记录
            $repair->save($data);

            // 4. 记录状态历史
            $this->recordAssetStatusHistory(
                $asset->id,
                $asset->status,
                $asset->status,
                $statusChanged ? '更新维修状态' : '更新维修数量',
                $repair->id,
                'repair',
                $quantityDiff,
                $this->operator
            );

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
     * 删除维修记录
     *
     * @param int $id 维修记录ID
     * @return Response
     */
    public function delete($id)
    {
        // 验证ID参数
        if (!is_numeric($id) || $id <= 0) {
            return $this->error('无效的维修记录ID');
        }

        // 检查维修记录是否存在
        $repair = RepairRecord::find($id);
        if (!$repair) {
            return $this->error('维修记录不存在', null, 404);
        }

        // 开始事务
        Db::startTrans();
        try {
            // 如果维修记录状态是维修中，需要恢复资产状态数量
            if ($repair->status == RepairRecord::STATUS_REPAIRING) {
                $asset = AssetInfo::find($repair->asset_id);
                if ($asset) {
                    // 减少维修中数量，增加正常数量
                    $asset->reduceRepairingQuantity($repair->repair_quantity);

                    // 记录状态历史
                    $this->recordAssetStatusHistory(
                        $asset->id,
                        $asset->status,
                        $asset->status,
                        '删除维修记录',
                        $repair->id,
                        'repair',
                        -$repair->repair_quantity,
                        $this->operator
                    );
                }
            }

            // 删除维修记录
            $repair->delete();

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
     * 完成维修
     *
     * @param int $id 维修记录ID
     * @return Response
     */
    public function completeRepair($id)
    {
        // 验证ID参数
        if (!is_numeric($id) || $id <= 0) {
            return $this->error('无效的维修记录ID');
        }

        // 获取请求数据
        $data = $this->getInputData('put');
        $data['id'] = $id;

        // 验证数据
        try {
            validate(RepairRecordValidate::class)
                ->scene('complete')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查维修记录是否存在
        $repair = RepairRecord::find($id);
        if (!$repair) {
            return $this->error('维修记录不存在', null, 404);
        }

        // 检查状态是否为维修中
        if ($repair->status != RepairRecord::STATUS_REPAIRING) {
            return $this->error('只有维修中的记录才能完成维修', null, 400);
        }

        // 获取资产
        $asset = AssetInfo::find($repair->asset_id);
        if (!$asset) {
            return $this->error('资产不存在', null, 404);
        }

        // 开始事务
        Db::startTrans();
        try {
            // 处理资产状态
            if ($data['status'] == RepairRecord::STATUS_REPAIRED) {
                // 减少维修中数量，增加正常数量
                $asset->reduceRepairingQuantity($repair->repair_quantity);
            } else if ($data['status'] == RepairRecord::STATUS_UNREPAIRABLE) {
                // 减少维修中数量，增加报废数量
                $asset->reduceRepairingQuantity($repair->repair_quantity);
                $asset->addScrappedQuantity($repair->repair_quantity, true);
            }

            // 更新维修记录状态
            $repair->status = $data['status'];
            $repair->save();

            // 记录状态历史
            $this->recordAssetStatusHistory(
                $asset->id,
                $asset->status,
                $asset->status,
                $data['status'] == RepairRecord::STATUS_REPAIRED ? '维修完成' : '无法修复',
                $repair->id,
                'repair',
                $repair->repair_quantity,
                $this->operator
            );

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(['success' => true], '维修完成');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('操作失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 获取维修状态选项
     *
     * @return Response
     */
    public function statusOptions()
    {
        $options = [];
        foreach (RepairRecord::$statusTextMap as $key => $value) {
            $options[] = [
                'value' => $key,
                'label' => $value
            ];
        }
        return $this->success($options);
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
    protected function recordAssetStatusHistory($assetId, $previousStatus, $newStatus, $changeReason, $relatedRecordId, $relatedRecordType, $changeQuantity, $operator)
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
