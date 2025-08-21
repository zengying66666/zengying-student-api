<?php

declare(strict_types=1);

namespace app\controller\teaching\dormitory;

use app\BaseController;
use app\model\Building;
use think\exception\ValidateException;
use think\facade\Db;
use think\Request;

/**
 * 宿舍楼管理控制器
 */
class BuildingController extends BaseController
{
    /**
     * 获取宿舍楼列表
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
        $status = isset($params['status']) ? (int)$params['status'] : null;

        $query = Building::order('id', 'desc');

        if (!empty($keywords)) {
            $query->where('building_number', 'like', "%{$keywords}%")
                ->whereOr('remark', 'like', "%{$keywords}%");
        }

        if ($status !== null) {
            $query->where('status', $status);
        }

        $total = $query->count();
        $list = $query->page($pageNum, $pageSize)->select();

        // 转换字段为驼峰格式
        $data = [
            'list' => $list,
            'total' => $total
        ];

        return $this->success($data);
    }

    /**
     * 获取所有宿舍楼（用于下拉选项）
     *
     * @return \think\Response
     */
    public function options()
    {
        $list = Building::where('status', 1)
            ->field('id, building_number, floors, room_count, status')
            ->order('building_number', 'asc')
            ->select();

        return $this->success($list);
    }

    /**
     * 获取宿舍楼详情
     *
     * @param int $id
     * @return \think\Response
     */
    public function read($id)
    {
        $building = Building::findOrEmpty($id);
        if ($building->isEmpty()) {
            return $this->error('宿舍楼不存在');
        }

        return $this->success($building);
    }

    /**
     * 添加宿舍楼
     *
     * @return \think\Response
     */
    public function save()
    {
        $data = $this->getInputData();

        try {
            // 验证数据
            validate(\app\validate\Building::class)
                ->scene('save')
                ->check($data);

            // 创建宿舍楼
            $building = new Building;
            $building->save($data);

            return $this->success(['id' => $building->id], '创建成功');
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        } catch (\Exception $e) {
            return $this->error('创建失败: ' . $e->getMessage());
        }
    }

    /**
     * 更新宿舍楼
     *
     * @return \think\Response
     */
    public function update()
    {
        $data = $this->getInputData();

        try {
            // 验证数据
            validate(\app\validate\Building::class)
                ->scene('update')
                ->check($data);

            // 检查宿舍楼是否存在
            $building = Building::findOrEmpty($data['id']);
            if ($building->isEmpty()) {
                return $this->error('宿舍楼不存在');
            }

            // 更新宿舍楼
            $building->save($data);

            return $this->success([], '更新成功');
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        } catch (\Exception $e) {
            return $this->error('更新失败: ' . $e->getMessage());
        }
    }

    /**
     * 删除宿舍楼
     *
     * @param int $id
     * @return \think\Response
     */
    public function delete($id)
    {
        try {
            // 验证ID
            validate(\app\validate\Building::class)
                ->scene('delete')
                ->check(['id' => $id]);

            // 检查宿舍楼是否存在
            $building = Building::findOrEmpty($id);
            if ($building->isEmpty()) {
                return $this->error('宿舍楼不存在');
            }

            // 检查是否有关联的宿舍
            $hasDormitory = \app\model\Dormitory::where('building_id', $id)->count();
            if ($hasDormitory > 0) {
                return $this->error('该宿舍楼下有宿舍，不能删除');
            }

            // 删除宿舍楼
            $building->delete();

            return $this->success([], '删除成功');
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        } catch (\Exception $e) {
            return $this->error('删除失败: ' . $e->getMessage());
        }
    }
}
