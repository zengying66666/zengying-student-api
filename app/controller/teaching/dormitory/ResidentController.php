<?php

declare(strict_types=1);

namespace app\controller\teaching\dormitory;

use app\BaseController;
use app\model\Resident;
use app\model\Dormitory;
use app\model\Building;
use think\exception\ValidateException;
use think\facade\Db;
use think\Request;

/**
 * 宿舍住宿人员管理控制器
 */
class ResidentController extends BaseController
{
    /**
     * 获取住宿人员列表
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
        $dormitoryId = $params['dormitory_id'] ?? null;
        $buildingId = $params['building_id'] ?? null;
        $checkInTimeRange = $params['check_in_time_range'] ?? null;

        $query = Resident::with(['dormitory' => function ($query) {
            $query->field('id, building_id, room_number');
        }])->order('dormitory_id', 'asc')->order('check_in_time', 'desc');

        if (!empty($keywords)) {
            $query->where('student_name|student_number', 'like', "%{$keywords}%")
                ->whereOr('remark', 'like', "%{$keywords}%");
        }

        if ($dormitoryId) {
            $query->where('dormitory_id', $dormitoryId);
        }

        if ($buildingId) {
            $query->whereExists(function ($query) use ($buildingId) {
                $query->table('dormitory')
                    ->where('dormitory.id = resident.dormitory_id')
                    ->where('dormitory.building_id', $buildingId);
            });
        }

        if ($checkInTimeRange && is_array($checkInTimeRange) && count($checkInTimeRange) == 2) {
            $query->whereBetween('check_in_time', $checkInTimeRange);
        }

        $total = $query->count();
        $list = $query->page($pageNum, $pageSize)->select();

        // 处理数据
        foreach ($list as &$item) {
            // 设置宿舍房间号
            if ($item->dormitory) {
                $item['room_number'] = $item->dormitory['room_number'];

                // 设置宿舍楼信息
                if (!empty($item->dormitory['building_id'])) {
                    $building = Building::findOrEmpty($item->dormitory['building_id']);
                    if (!$building->isEmpty()) {
                        $item['building_id'] = $building['id'];
                        $item['building_name'] = $building['building_number'];
                    }
                }
            }

            // 处理性别显示
            $item['gender_text'] = $item['gender'] == 1 ? '男' : ($item['gender'] == 2 ? '女' : '未知');

            // 处理状态显示
            $item['status_text'] = $item['status'] == 1 ? '在住' : '已离开';
        }

        $data = [
            'list' => $list,
            'total' => $total
        ];

        return $this->success($data);
    }

    /**
     * 获取住宿人员详情
     *
     * @param int $id
     * @return \think\Response
     */
    public function read($id)
    {
        $resident = Resident::findOrEmpty($id);
        if ($resident->isEmpty()) {
            return $this->error('住宿人员记录不存在');
        }

        // 获取宿舍信息
        if (!empty($resident['dormitory_id'])) {
            $dormitory = Dormitory::findOrEmpty($resident['dormitory_id']);
            if (!$dormitory->isEmpty()) {
                $resident['room_number'] = $dormitory['room_number'];

                // 获取宿舍楼信息
                if (!empty($dormitory['building_id'])) {
                    $building = Building::findOrEmpty($dormitory['building_id']);
                    if (!$building->isEmpty()) {
                        $resident['building_id'] = $building['id'];
                        $resident['building_name'] = $building['building_number'];
                    }
                }
            }
        }

        return $this->success($resident);
    }

    /**
     * 添加住宿人员
     *
     * @return \think\Response
     */
    public function save()
    {
        $data = $this->getInputData();

        try {
            // 启动事务
            Db::startTrans();

            // 验证数据
            validate(\app\validate\Resident::class)
                ->scene('save')
                ->check($data);

            // 查询宿舍信息
            $dormitory = Dormitory::findOrEmpty($data['dormitory_id']);
            if ($dormitory->isEmpty()) {
                Db::rollback();
                return $this->error('宿舍不存在');
            }

            // 检查是否满员
            if ($dormitory['occupied_count'] >= $dormitory['capacity']) {
                Db::rollback();
                return $this->error('该宿舍已满员');
            }

            // 创建住宿人员记录
            $resident = new Resident;
            $resident->save($data);

            // 同步更新学生档案的住宿状态
            $this->updateStudentArchiveStatus($data['student_number'], 1, $data['dormitory_id']);

            // 更新宿舍入住人数和状态
            $this->updateDormitoryOccupancy($data['dormitory_id']);

            Db::commit();
            return $this->success(['id' => $resident->id], '创建成功');
        } catch (ValidateException $e) {
            Db::rollback();
            return $this->error($e->getMessage());
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('创建失败: ' . $e->getMessage());
        }
    }

    /**
     * 更新住宿人员
     *
     * @return \think\Response
     */
    public function update()
    {
        $data = $this->getInputData();

        try {
            // 启动事务
            Db::startTrans();

            // 验证数据
            validate(\app\validate\Resident::class)
                ->scene('update')
                ->check($data);

            // 检查住宿人员记录是否存在
            $resident = Resident::findOrEmpty($data['id']);
            if ($resident->isEmpty()) {
                Db::rollback();
                return $this->error('住宿人员记录不存在');
            }

            // 获取原来的宿舍ID
            $oldDormitoryId = $resident['dormitory_id'];
            $newDormitoryId = $data['dormitory_id'] ?? $oldDormitoryId;

            // 如果宿舍变更，需要验证新宿舍是否有足够空间
            if ($newDormitoryId != $oldDormitoryId && isset($data['status']) && $data['status'] == 1) {
                $newDormitory = Dormitory::findOrEmpty($newDormitoryId);
                if ($newDormitory->isEmpty()) {
                    Db::rollback();
                    return $this->error('新宿舍不存在');
                }

                // 检查新宿舍是否满员
                if ($newDormitory['occupied_count'] >= $newDormitory['capacity']) {
                    Db::rollback();
                    return $this->error('新宿舍已满员');
                }
            }

            // 如果状态从在住变为离开，自动设置实际离开时间
            if ($resident['status'] == 1 && isset($data['status']) && $data['status'] == 0 && empty($data['actual_check_out_time'])) {
                $data['actual_check_out_time'] = date('Y-m-d H:i:s');

                // 同步更新学生档案的住宿状态，dormitoryId参数已在函数中处理退宿逻辑
                $this->updateStudentArchiveStatus($resident['student_number'], 0);

                // 确保更新宿舍占用状态
                $this->updateDormitoryOccupancy($oldDormitoryId);
            }

            // 如果状态变更是从离开变为入住
            if ($resident['status'] == 0 && isset($data['status']) && $data['status'] == 1) {
                // 同步更新学生档案的住宿状态
                $this->updateStudentArchiveStatus($resident['student_number'], 1, $newDormitoryId);
            }

            // 更新住宿人员记录
            $resident->save($data);

            // 如果宿舍变更或状态变更，需要更新相关宿舍的入住人数和状态
            if (
                $newDormitoryId != $oldDormitoryId ||
                ($resident['status'] != ($data['status'] ?? $resident['status']))
            ) {

                // 更新原宿舍入住状态
                $this->updateDormitoryOccupancy($oldDormitoryId);

                // 如果宿舍变更，还需更新新宿舍入住状态
                if ($newDormitoryId != $oldDormitoryId) {
                    $this->updateDormitoryOccupancy($newDormitoryId);
                }
            }

            Db::commit();
            return $this->success([], '更新成功');
        } catch (ValidateException $e) {
            Db::rollback();
            return $this->error($e->getMessage());
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('更新失败: ' . $e->getMessage());
        }
    }

    /**
     * 删除住宿人员
     *
     * @param int $id
     * @return \think\Response
     */
    public function delete($id)
    {
        try {
            // 启动事务
            Db::startTrans();

            // 验证ID
            validate(\app\validate\Resident::class)
                ->scene('delete')
                ->check(['id' => $id]);

            // 检查住宿人员记录是否存在
            $resident = Resident::findOrEmpty($id);
            if ($resident->isEmpty()) {
                Db::rollback();
                return $this->error('住宿人员记录不存在');
            }

            // 检查是否为在住状态
            if ($resident['status'] == 1) {
                Db::rollback();
                return $this->error('该学生当前为在住状态，请先办理退宿手续');
            }

            // 同步更新学生档案的住宿状态（如果是刚刚退宿未更新的）
            $this->updateStudentArchiveStatus($resident['student_number'], 0);

            // 获取宿舍ID
            $dormitoryId = $resident['dormitory_id'];

            // 删除住宿人员记录
            $resident->delete();

            // 更新宿舍入住状态（虽然是已离开状态，但为了保险起见）
            $this->updateDormitoryOccupancy($dormitoryId);

            Db::commit();
            return $this->success([], '删除成功');
        } catch (ValidateException $e) {
            Db::rollback();
            return $this->error($e->getMessage());
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('删除失败: ' . $e->getMessage());
        }
    }

    /**
     * 获取指定宿舍的住宿人员列表
     *
     * @param int $dormitoryId
     * @return \think\Response
     */
    public function getByDormitory($dormitoryId)
    {
        // 检查宿舍是否存在
        $dormitory = Dormitory::findOrEmpty($dormitoryId);
        if ($dormitory->isEmpty()) {
            return $this->error('宿舍不存在');
        }

        // 获取在住人员列表
        $list = Resident::where('dormitory_id', $dormitoryId)
            ->where('status', 1)
            ->field('id, dormitory_id, student_name, student_number, gender, phone, check_in_time, status')
            ->order('check_in_time', 'asc')
            ->select();

        return $this->success($list);
    }

    /**
     * 更新宿舍入住人数和状态
     *
     * @param int $dormitoryId 宿舍ID
     * @return void
     */
    private function updateDormitoryOccupancy($dormitoryId)
    {
        $dormitory = Dormitory::findOrEmpty($dormitoryId);
        if ($dormitory->isEmpty()) {
            return;
        }

        // 计算在住人数
        $occupiedCount = Resident::where('dormitory_id', $dormitoryId)
            ->where('status', 1)
            ->count();

        // 确定入住状态
        if ($occupiedCount <= 0) {
            $occupancyStatus = Dormitory::OCCUPANCY_STATUS_VACANT;
        } elseif ($occupiedCount >= $dormitory['capacity']) {
            $occupancyStatus = Dormitory::OCCUPANCY_STATUS_FULL;
        } else {
            $occupancyStatus = Dormitory::OCCUPANCY_STATUS_PARTIAL;
        }

        // 更新宿舍信息
        $dormitory->save([
            'occupied_count' => $occupiedCount,
            'occupancy_status' => $occupancyStatus
        ]);
    }

    /**
     * 更新学生档案住宿状态
     * @param string $studentNumber 学号
     * @param int $dormitoryStatus 住宿状态 0:不住宿, 1:住宿
     * @param int|null $dormitoryId 宿舍ID
     * @return bool
     */
    private function updateStudentArchiveStatus($studentNumber, $dormitoryStatus, $dormitoryId = null)
    {
        // 查找学生档案
        $student = \app\model\StudentArchive::where('student_number', $studentNumber)->find();
        if (!$student) {
            return false;
        }

        $updateData = [
            'dormitory_status' => $dormitoryStatus
        ];

        // 如果是退宿，清空宿舍相关信息
        if ($dormitoryStatus == 0) {
            $updateData['dormitory_id'] = null;
            $updateData['building_id'] = null;
            $updateData['floor'] = null;
            $updateData['room_number'] = null;
        }
        // 如果是入住，且提供了宿舍ID
        elseif ($dormitoryStatus == 1 && $dormitoryId) {
            $dormitory = \app\model\Dormitory::findOrEmpty($dormitoryId);
            if (!$dormitory->isEmpty()) {
                $updateData['dormitory_id'] = $dormitoryId;
                $updateData['building_id'] = $dormitory['building_id'];
                $updateData['floor'] = $dormitory['floor'];
                $updateData['room_number'] = $dormitory['room_number'];
            }
        }

        // 更新学生档案
        return $student->save($updateData) !== false;
    }
}
