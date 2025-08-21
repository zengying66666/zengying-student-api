<?php

declare(strict_types=1);

namespace app\controller\teaching\dormitory;

use app\BaseController;
use app\model\Dormitory;
use app\model\Building;
use think\exception\ValidateException;
use think\facade\Db;
use think\Request;

/**
 * 宿舍管理控制器
 */
class DormitoryController extends BaseController
{
    /**
     * 获取宿舍列表
     *
     * @param Request $request
     * @return \think\Response
     */
    public function list(Request $request)
    {
        $params = $this->getInputData();
        $pageNum = (int)($params['page_num'] ?? 1);
        $pageSize = (int)($params['page_size'] ?? 10);
        $keywords = $params['keywords'] ?? '';
        $buildingId = $params['building_id'] ?? null;
        $floor = isset($params['floor']) ? (int)$params['floor'] : null;
        $occupancyStatus = $params['occupancy_status'] ?? null;

        $query = Dormitory::with(['building' => function ($query) {
            $query->field('id, building_number');
        }])->order('building_id', 'asc')->order('room_number', 'asc');

        if (!empty($keywords)) {
            $query->where('room_number', 'like', "%{$keywords}%")
                ->whereOr('remark', 'like', "%{$keywords}%");
        }

        if ($buildingId) {
            $query->where('building_id', $buildingId);
        }

        if ($floor !== null) {
            $query->where('floor', $floor);
        }

        if ($occupancyStatus) {
            $query->where('occupancy_status', $occupancyStatus);
        }

        $total = $query->count();
        $list = $query->page($pageNum, $pageSize)->select();

        // 处理数据
        foreach ($list as &$item) {
            // 设置宿舍楼名称
            $item['building_name'] = $item->building ? $item->building['building_number'] : '';
        }

        $data = [
            'list' => $list,
            'total' => $total
        ];

        return $this->success($data);
    }

    /**
     * 获取宿舍详情
     *
     * @param int $id
     * @return \think\Response
     */
    public function read($id)
    {
        $dormitory = Dormitory::findOrEmpty($id);
        if ($dormitory->isEmpty()) {
            return $this->error('宿舍不存在');
        }

        // 获取宿舍楼信息
        if (!empty($dormitory['building_id'])) {
            $building = Building::find($dormitory['building_id']);
            if ($building) {
                $dormitory['building_name'] = $building['building_number'];
            }
        }

        return $this->success($dormitory);
    }

    /**
     * 添加宿舍
     *
     * @return \think\Response
     */
    public function save()
    {
        $data = $this->getInputData();

        try {
            // 验证数据
            validate(\app\validate\Dormitory::class)
                ->scene('save')
                ->check($data);

            // 设置初始状态
            $data['occupied_count'] = 0;
            $data['occupancy_status'] = Dormitory::OCCUPANCY_STATUS_VACANT;

            // 创建宿舍
            $dormitory = new Dormitory;
            $dormitory->save($data);

            return $this->success(['id' => $dormitory->id], '创建成功');
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        } catch (\Exception $e) {
            return $this->error('创建失败: ' . $e->getMessage());
        }
    }

    /**
     * 更新宿舍
     *
     * @return \think\Response
     */
    public function update()
    {
        $data = $this->getInputData();

        try {
            // 验证数据
            validate(\app\validate\Dormitory::class)
                ->scene('update')
                ->check($data);

            // 检查宿舍是否存在
            $dormitory = Dormitory::findOrEmpty($data['id']);
            if ($dormitory->isEmpty()) {
                return $this->error('宿舍不存在');
            }

            // 检查是否有入住人员，如果有，需要特别处理容量变更
            if ($dormitory['occupied_count'] > 0) {
                // 不允许将容量设置小于已入住人数
                if (isset($data['capacity']) && $data['capacity'] < $dormitory['occupied_count']) {
                    return $this->error('宿舍容量不能小于当前入住人数');
                }
            }

            // 不直接更新入住人数和入住状态，这应该由住宿人员管理控制
            if (isset($data['occupied_count'])) unset($data['occupied_count']);
            if (isset($data['occupancy_status'])) unset($data['occupancy_status']);

            // 更新宿舍
            $dormitory->save($data);

            // 如果更新了容量，需要重新计算入住状态
            if (isset($data['capacity']) && $data['capacity'] != $dormitory['capacity']) {
                $this->updateOccupancyStatus($dormitory['id']);
            }

            return $this->success([], '更新成功');
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        } catch (\Exception $e) {
            return $this->error('更新失败: ' . $e->getMessage());
        }
    }

    /**
     * 删除宿舍
     *
     * @param int $id
     * @return \think\Response
     */
    public function delete($id)
    {
        try {
            // 验证ID
            validate(\app\validate\Dormitory::class)
                ->scene('delete')
                ->check(['id' => $id]);

            // 检查宿舍是否存在
            $dormitory = Dormitory::findOrEmpty($id);
            if ($dormitory->isEmpty()) {
                return $this->error('宿舍不存在');
            }

            // 检查是否有入住人员
            if ($dormitory['occupied_count'] > 0) {
                return $this->error('该宿舍有入住人员，不能删除');
            }

            // 检查是否有关联的住宿人员记录
            $hasResident = \app\model\Resident::where('dormitory_id', $id)->count();
            if ($hasResident > 0) {
                return $this->error('该宿舍有住宿记录，不能删除');
            }

            // 删除宿舍
            $dormitory->delete();

            return $this->success([], '删除成功');
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        } catch (\Exception $e) {
            return $this->error('删除失败: ' . $e->getMessage());
        }
    }

    /**
     * 获取指定宿舍楼的宿舍列表
     *
     * @param int $buildingId
     * @return \think\Response
     */
    public function getByBuilding($buildingId)
    {
        // 检查宿舍楼是否存在
        $building = Building::findOrEmpty($buildingId);
        if ($building->isEmpty()) {
            return $this->error('宿舍楼不存在');
        }

        // 获取可用的宿舍列表
        $list = Dormitory::where('building_id', $buildingId)
            ->where('status', 1)
            ->field('id, building_id, floor, room_number, occupancy_status, capacity, occupied_count')
            ->order('floor', 'asc')
            ->order('room_number', 'asc')
            ->select();

        // 设置宿舍楼名称
        foreach ($list as &$item) {
            $item['building_name'] = $building['building_number'];
        }

        return $this->success($list);
    }

    /**
     * 更新宿舍入住状态
     *
     * @param int $dormitoryId 宿舍ID
     * @return void
     */
    private function updateOccupancyStatus($dormitoryId)
    {
        $dormitory = Dormitory::findOrEmpty($dormitoryId);
        if ($dormitory->isEmpty()) {
            return;
        }

        // 根据入住人数和容量更新入住状态
        $occupiedCount = $dormitory['occupied_count'];
        $capacity = $dormitory['capacity'];

        if ($occupiedCount <= 0) {
            $occupancyStatus = Dormitory::OCCUPANCY_STATUS_VACANT;
        } elseif ($occupiedCount >= $capacity) {
            $occupancyStatus = Dormitory::OCCUPANCY_STATUS_FULL;
        } else {
            $occupancyStatus = Dormitory::OCCUPANCY_STATUS_PARTIAL;
        }

        // 更新状态
        if ($dormitory['occupancy_status'] != $occupancyStatus) {
            $dormitory->save(['occupancy_status' => $occupancyStatus]);
        }
    }
}
