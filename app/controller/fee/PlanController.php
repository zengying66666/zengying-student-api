<?php

declare(strict_types=1);

namespace app\controller\fee;

use app\BaseController;
use app\model\FeePlan;
use app\model\FeeType;
use app\model\FeePlanGrade;
use app\model\Grade;
use app\validate\FeePlan as FeePlanValidate;
use think\App;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Request;
use think\Response;

/**
 * 收费计划控制器
 */
class PlanController extends BaseController
{
    /**
     * 当前用户名
     * @var string
     */
    protected $userName;

    /**
     * 构造函数
     * @param App $app 应用实例
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        // 初始化当前用户名
        $this->userName = request()->userInfo['username'] ?? '系统管理员';
    }

    /**
     * 获取收费计划列表
     *
     * @return Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('page', 1, 'intval');
        $limit = Request::param('limit', 10, 'intval');
        $keywords = Request::param('keywords', '', 'trim');
        $feeType = Request::param('feeType', '', 'trim');
        $startTime = Request::param('startTime', '', 'trim');
        $endTime = Request::param('endTime', '', 'trim');
        $gradeId = Request::param('gradeId', '', 'trim');

        // 构建查询
        $query = FeePlan::alias('p')
            ->leftJoin('fee_type ft', 'p.fee_type_id = ft.id')
            ->field('p.*, ft.name as fee_type')
            ->where('p.is_deleted', 0);

        // 应用搜索条件
        if (!empty($keywords)) {
            $query->where('p.fee_name', 'like', "%{$keywords}%");
        }

        if (!empty($feeType)) {
            $query->where('ft.id', $feeType);
        }

        if (!empty($startTime)) {
            $query->where('p.start_time', '>=', $startTime);
        }

        if (!empty($endTime)) {
            $query->where('p.end_time', '<=', $endTime);
        }

        // 按年级筛选
        if (!empty($gradeId)) {
            $planIds = FeePlanGrade::where('grade_id', $gradeId)->column('fee_plan_id');
            if (!empty($planIds)) {
                $query->whereIn('p.id', $planIds);
            } else {
                // 如果没有关联记录，返回空结果
                return $this->success([
                    'list' => [],
                    'total' => 0
                ]);
            }
        }

        // 获取总记录数
        $total = $query->count();

        // 获取分页数据
        $list = $query->page($page, $limit)
            ->order('p.id', 'desc')
            ->select()
            ->toArray();

        // 获取关联的年级信息
        foreach ($list as &$item) {
            $gradeIds = FeePlanGrade::where('fee_plan_id', $item['id'])->column('grade_id');
            $grades = [];
            if (!empty($gradeIds)) {
                $grades = Grade::whereIn('id', $gradeIds)->select()->toArray();
            }
            $item['grades'] = $grades;
        }

        // 返回结果
        return $this->success([
            'list' => $list,
            'total' => $total
        ]);
    }

    /**
     * 获取收费计划详情
     *
     * @param int $id 收费计划ID
     * @return Response
     */
    public function read($id)
    {
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询收费计划
        $feePlan = FeePlan::alias('p')
            ->leftJoin('fee_type ft', 'p.fee_type_id = ft.id')
            ->field('p.*, ft.name as fee_type')
            ->where('p.id', $id)
            ->where('p.is_deleted', 0)
            ->find();

        if (!$feePlan) {
            return $this->error('收费计划不存在', null, 404);
        }

        // 获取关联的年级
        $gradeIds = FeePlanGrade::where('fee_plan_id', $id)->column('grade_id');
        $grades = [];
        if (!empty($gradeIds)) {
            $grades = Grade::whereIn('id', $gradeIds)
                ->where('status', Grade::STATUS_ENABLED)
                ->select()
                ->toArray();
        }
        $feePlan['grades'] = $grades;
        $feePlan['grade_ids'] = $gradeIds;

        // 返回结果
        return $this->success($feePlan);
    }

    /**
     * 新增收费计划
     *
     * @return Response
     */
    public function save()
    {
        // 获取请求数据并自动转换字段名
        $data = $this->getInputData('post');

        // 获取关联年级ID数组
        $gradeIds = isset($data['grade_ids']) ? $data['grade_ids'] : [];
        unset($data['grade_ids']);

        // 设置添加人
        $data['operator'] = $this->userName;
        $data['operate_time'] = date('Y-m-d H:i:s');

        // 验证数据
        try {
            validate(FeePlanValidate::class)
                ->scene('add')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查收费类型是否存在
        $feeType = FeeType::where('id', $data['fee_type_id'])
            ->where('is_deleted', 0)
            ->find();
        if (!$feeType) {
            return $this->error('收费类型不存在');
        }

        // 验证年级是否存在
        if (!empty($gradeIds)) {
            $existingGradeCount = Grade::whereIn('id', $gradeIds)
                ->where('status', Grade::STATUS_ENABLED)
                ->count();
            if (count($gradeIds) != $existingGradeCount) {
                return $this->error('部分年级不存在或已禁用');
            }
        }

        // 开启事务
        Db::startTrans();
        try {
            // 创建收费计划
            $feePlan = new FeePlan();
            $feePlan->save($data);

            // 保存年级关联
            if (!empty($gradeIds)) {
                $planGrades = [];
                foreach ($gradeIds as $gradeId) {
                    $planGrades[] = [
                        'fee_plan_id' => $feePlan->id,
                        'grade_id' => $gradeId,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ];
                }
                (new FeePlanGrade())->saveAll($planGrades);
            }

            // 提交事务
            Db::commit();
            return $this->success(['id' => $feePlan->id], '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('添加失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新收费计划
     *
     * @param int $id 收费计划ID
     * @return Response
     */
    public function update($id)
    {
        // 获取请求数据并自动转换字段名
        $data = $this->getInputData('put');
        $data['id'] = $id;

        // 获取关联年级ID数组
        $gradeIds = isset($data['grade_ids']) ? $data['grade_ids'] : [];
        unset($data['grade_ids']);

        // 验证数据
        try {
            validate(FeePlanValidate::class)
                ->scene('edit')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询收费计划是否存在
        $feePlan = FeePlan::where('id', $id)
            ->where('is_deleted', 0)
            ->find();

        if (!$feePlan) {
            return $this->error('收费计划不存在', null, 404);
        }

        // 检查收费类型是否存在
        $feeType = FeeType::where('id', $data['fee_type_id'])
            ->where('is_deleted', 0)
            ->find();
        if (!$feeType) {
            return $this->error('收费类型不存在');
        }

        // 验证年级是否存在
        if (!empty($gradeIds)) {
            $existingGradeCount = Grade::whereIn('id', $gradeIds)
                ->where('status', Grade::STATUS_ENABLED)
                ->count();
            if (count($gradeIds) != $existingGradeCount) {
                return $this->error('部分年级不存在或已禁用');
            }
        }

        // 更新操作信息
        $data['operator'] = $this->userName;
        $data['operate_time'] = date('Y-m-d H:i:s');

        // 开启事务
        Db::startTrans();
        try {
            // 更新收费计划
            $feePlan->save($data);

            // 更新年级关联（先删除旧关联，再添加新关联）
            FeePlanGrade::where('fee_plan_id', $id)->delete();
            if (!empty($gradeIds)) {
                $planGrades = [];
                foreach ($gradeIds as $gradeId) {
                    $planGrades[] = [
                        'fee_plan_id' => $id,
                        'grade_id' => $gradeId,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ];
                }
                (new FeePlanGrade())->saveAll($planGrades);
            }

            // 提交事务
            Db::commit();
            return $this->success(['success' => true], '更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('更新失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 删除收费计划
     *
     * @param int $id 收费计划ID
     * @return Response
     */
    public function delete($id)
    {
        // 验证参数
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询收费计划是否存在
        $feePlan = FeePlan::where('id', $id)
            ->where('is_deleted', 0)
            ->find();

        if (!$feePlan) {
            return $this->error('收费计划不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 删除关联的年级
            FeePlanGrade::where('fee_plan_id', $id)->delete();

            // 逻辑删除
            $feePlan->is_deleted = 1;
            $feePlan->save();

            // 提交事务
            Db::commit();
            return $this->success(['success' => true], '删除成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('删除失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 获取年级列表
     *
     * @return Response
     */
    public function getGradeList()
    {
        // 获取所有启用状态的年级
        $grades = Grade::where('status', Grade::STATUS_ENABLED)
            ->field('id, name')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        return $this->success($grades);
    }
}
