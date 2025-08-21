<?php

declare(strict_types=1);

namespace app\controller\asset;

use app\BaseController;
use app\model\AssetInfo;
use app\model\ScrapRecord;
use app\validate\ScrapRecordValidate;
use think\exception\ValidateException;
use think\facade\Request;
use think\facade\Db;
use think\Response;
use think\App;

/**
 * 报废记录控制器
 */
class ScrapRecordController extends BaseController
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
     * 获取资产的报废记录
     *
     * @param int $assetId 资产ID
     * @return Response
     */
    public function getAssetScraps($assetId)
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

        // 查询报废记录
        $scraps = ScrapRecord::where('asset_id', $assetId)
            ->order('scrap_time', 'desc')
            ->select();

        // 返回结果
        return $this->success($scraps);
    }

    /**
     * 获取所有报废记录（带分页和筛选）
     *
     * @return Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('page/d', 1);
        $limit = Request::param('limit/d', 10);
        $assetId = Request::param('asset_id/d', null);
        $scrapTimeStart = Request::param('scrap_time_start/s', '');
        $scrapTimeEnd = Request::param('scrap_time_end/s', '');
        $scrapReason = Request::param('scrap_reason/s', '');

        // 构建查询
        $query = ScrapRecord::alias('s')
            ->leftJoin('asset_info a', 's.asset_id = a.id')
            ->field('s.*, a.name as asset_name');

        // 应用筛选条件
        if ($assetId !== null) {
            $query->where('s.asset_id', $assetId);
        }
        if (!empty($scrapTimeStart)) {
            $query->where('s.scrap_time', '>=', $scrapTimeStart);
        }
        if (!empty($scrapTimeEnd)) {
            $query->where('s.scrap_time', '<=', $scrapTimeEnd);
        }
        if (!empty($scrapReason)) {
            $query->where('s.scrap_reason', 'like', "%{$scrapReason}%");
        }

        // 执行分页查询
        $list = $query->order('s.scrap_time', 'desc')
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
     * 添加报废记录
     *
     * @return Response
     */
    public function save()
    {
        // 获取请求数据
        $data = $this->getInputData('post');

        // 验证数据
        try {
            validate(ScrapRecordValidate::class)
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
        if (!isset($data['scrap_quantity'])) {
            $data['scrap_quantity'] = 1; // 默认报废1个
        }

        // 开始事务
        Db::startTrans();
        try {
            // 创建报废记录
            $scrap = new ScrapRecord();
            $scrap->save($data);

            try {
                // 增加报废数量，减少正常数量
                $asset->addScrappedQuantity($data['scrap_quantity']);

                // 记录状态历史
                $this->recordAssetStatusHistory(
                    $asset->id,
                    $asset->status,
                    $asset->status,
                    '添加报废记录',
                    $scrap->id,
                    'scrap',
                    $data['scrap_quantity'],
                    $this->operator
                );
            } catch (\Exception $e) {
                throw new \Exception('处理资产状态失败: ' . $e->getMessage());
            }

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(['id' => $scrap->id], '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('添加失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 获取报废记录详情
     *
     * @param int $id 报废记录ID
     * @return Response
     */
    public function read($id)
    {
        // 验证ID参数
        if (!is_numeric($id) || $id <= 0) {
            return $this->error('无效的报废记录ID');
        }

        // 查询报废记录
        $scrap = ScrapRecord::alias('s')
            ->leftJoin('asset_info a', 's.asset_id = a.id')
            ->field('s.*, a.name as asset_name')
            ->where('s.id', $id)
            ->find();

        if (!$scrap) {
            return $this->error('报废记录不存在', null, 404);
        }

        // 获取资产状态数量信息
        $asset = AssetInfo::find($scrap->asset_id);
        if ($asset) {
            $scrap['asset_quantity_info'] = $asset->getQuantitySummary();
        }

        // 返回结果
        return $this->success($scrap);
    }

    /**
     * 更新报废记录
     *
     * @param int $id 报废记录ID
     * @return Response
     */
    public function update($id)
    {
        // 验证ID参数
        if (!is_numeric($id) || $id <= 0) {
            return $this->error('无效的报废记录ID');
        }

        // 获取请求数据
        $data = $this->getInputData('put');
        $data['id'] = $id;

        // 验证数据
        try {
            validate(ScrapRecordValidate::class)
                ->scene('update')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查报废记录是否存在
        $scrap = ScrapRecord::find($id);
        if (!$scrap) {
            return $this->error('报废记录不存在', null, 404);
        }

        // 检查资产是否存在
        $asset = AssetInfo::find($data['asset_id']);
        if (!$asset) {
            return $this->error('所选资产不存在');
        }

        // 检查数量变更
        $oldScrapQuantity = $scrap->scrap_quantity;
        $newScrapQuantity = $data['scrap_quantity'];
        $quantityDiff = $newScrapQuantity - $oldScrapQuantity;

        // 开始事务
        Db::startTrans();
        try {
            // 先恢复原有报废对资产的影响
            if ($oldScrapQuantity > 0) {
                // 减少报废数量，增加正常数量
                $asset->reduceScrappedQuantity($oldScrapQuantity);
            }

            // 更新报废记录
            $scrap->save($data);

            // 重新应用新的报废数量
            if ($newScrapQuantity > 0) {
                // 增加报废数量，减少正常数量
                $asset->addScrappedQuantity($newScrapQuantity);
            }

            // 记录状态历史
            $this->recordAssetStatusHistory(
                $asset->id,
                $asset->status,
                $asset->status,
                '更新报废记录',
                $scrap->id,
                'scrap',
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
     * 删除报废记录
     *
     * @param int $id 报废记录ID
     * @return Response
     */
    public function delete($id)
    {
        // 验证ID参数
        if (!is_numeric($id) || $id <= 0) {
            return $this->error('无效的报废记录ID');
        }

        // 检查报废记录是否存在
        $scrap = ScrapRecord::find($id);
        if (!$scrap) {
            return $this->error('报废记录不存在', null, 404);
        }

        // 获取资产
        $asset = AssetInfo::find($scrap->asset_id);
        if (!$asset) {
            return $this->error('资产不存在', null, 404);
        }

        // 开始事务
        Db::startTrans();
        try {
            // 恢复资产可用数量
            if ($scrap->scrap_quantity > 0) {
                // 减少报废数量，增加正常数量
                $asset->reduceScrappedQuantity($scrap->scrap_quantity);

                // 记录状态历史
                $this->recordAssetStatusHistory(
                    $asset->id,
                    $asset->status,
                    $asset->status,
                    '删除报废记录',
                    $scrap->id,
                    'scrap',
                    -$scrap->scrap_quantity,
                    $this->operator
                );
            }

            // 删除报废记录
            $scrap->delete();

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
     * 从维修记录创建报废记录
     * 
     * @param int $repairId 维修记录ID
     * @return Response
     */
    public function createFromRepair($repairId)
    {
        // 验证ID参数
        if (!is_numeric($repairId) || $repairId <= 0) {
            return $this->error('无效的维修记录ID');
        }

        // 获取请求数据
        $data = $this->getInputData('post');

        // 验证数据
        if (empty($repairId)) {
            return $this->error('维修记录ID不能为空');
        }

        // 查询维修记录
        $repair = \app\model\RepairRecord::find($repairId);
        if (!$repair) {
            return $this->error('维修记录不存在', null, 404);
        }

        // 检查维修记录状态是否为无法修复
        if ($repair->status != \app\model\RepairRecord::STATUS_UNREPAIRABLE) {
            return $this->error('只有无法修复的维修记录才能创建报废记录');
        }

        // 创建报废记录数据
        $scrapData = [
            'asset_id' => $repair->asset_id,
            'scrap_time' => date('Y-m-d'),
            'scrap_reason' => $data['scrap_reason'] ?? ('无法修复：' . $repair->repair_content),
            'residual_value' => $data['residual_value'] ?? 0,
            'scrap_quantity' => $repair->repair_quantity,
            'remark' => $data['remark'] ?? ('由维修记录创建：' . $repair->id)
        ];

        // 验证数据
        try {
            validate(ScrapRecordValidate::class)
                ->scene('create')
                ->check($scrapData);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查资产是否存在
        $asset = AssetInfo::find($repair->asset_id);
        if (!$asset) {
            return $this->error('所选资产不存在');
        }

        // 开始事务
        Db::startTrans();
        try {
            // 创建报废记录
            $scrap = new ScrapRecord();
            $scrap->save($scrapData);

            // 记录状态历史
            $this->recordAssetStatusHistory(
                $asset->id,
                $asset->status,
                $asset->status,
                '维修无法修复，创建报废记录',
                $scrap->id,
                'scrap',
                $scrap->scrap_quantity,
                $this->operator
            );

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(['id' => $scrap->id], '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('添加失败: ' . $e->getMessage(), null, 500);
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
