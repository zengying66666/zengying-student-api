<?php

declare(strict_types=1);

namespace app\controller\teaching;

use app\BaseController;
use app\model\MajorAdjustment;
use app\model\Major;
use app\validate\MajorAdjustment as MajorAdjustmentValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Request;

/**
 * 专业调整控制器
 */
class MajorAdjustmentController extends BaseController
{
    /**
     * 专业调整验证器
     * @var MajorAdjustmentValidate
     */
    protected $validate;

    /**
     * 初始化
     */
    protected function initialize()
    {
        parent::initialize();
        $this->validate = new MajorAdjustmentValidate();
    }

    /**
     * 获取专业调整列表
     *
     * @return \think\Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('pageNum', 1, 'intval');
        $pageSize = Request::param('pageSize', 10, 'intval');
        $keywords = Request::param('keywords', '', 'trim');
        $adjustmentType = Request::param('adjustmentType', '', 'intval');
        $approvalStatus = Request::param('approvalStatus', '', 'intval');
        $startTime = Request::param('startTime', '', 'trim');
        $endTime = Request::param('endTime', '', 'trim');

        // 构建查询
        $query = MajorAdjustment::alias('ma')
            ->leftJoin('major m', 'ma.major_id = m.id')
            ->field('ma.*, m.name as original_major_name, m.code as original_major_code')
            ->order('ma.apply_time DESC');

        // 应用筛选条件
        if (!empty($keywords)) {
            $query = $query->where(function ($q) use ($keywords) {
                $q->where('ma.apply_user', 'like', "%{$keywords}%")
                    ->whereOr('m.name', 'like', "%{$keywords}%")
                    ->whereOr('m.code', 'like', "%{$keywords}%");
            });
        }

        if ($adjustmentType !== '') {
            $query = $query->where('ma.adjustment_type', $adjustmentType);
        }

        if ($approvalStatus !== '') {
            $query = $query->where('ma.approval_status', $approvalStatus);
        }

        // 时间范围筛选
        if (!empty($startTime) && !empty($endTime)) {
            $query = $query->where('ma.apply_time', 'between', [$startTime, $endTime]);
        } elseif (!empty($startTime)) {
            $query = $query->where('ma.apply_time', '>=', $startTime);
        } elseif (!empty($endTime)) {
            $query = $query->where('ma.apply_time', '<=', $endTime);
        }

        // 获取总记录数
        $total = $query->count();

        // 获取分页数据
        $list = $query->page($page, $pageSize)
            ->select()
            ->each(function ($item) {
                $item['adjustment_type_text'] = $item->adjustment_type_text;
                $item['approval_status_text'] = $item->approval_status_text;
                return $item;
            })
            ->toArray();

        // 返回结果
        return $this->success([
            'list' => $list,
            'total' => $total
        ]);
    }

    /**
     * 获取专业调整详情
     *
     * @param int $id 专业调整ID
     * @return \think\Response
     */
    public function read($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询专业调整详情
        $adjustment = MajorAdjustment::find($id);

        if (!$adjustment) {
            return $this->error('专业调整申请不存在', null, 404);
        }

        // 附加原专业信息
        if ($adjustment->major_id) {
            $adjustment->originalMajor;
        }

        // 添加文本显示
        $adjustment['adjustment_type_text'] = $adjustment->adjustment_type_text;
        $adjustment['approval_status_text'] = $adjustment->approval_status_text;

        // 返回结果
        return $this->success($adjustment);
    }

    /**
     * 提交专业调整申请
     *
     * @return \think\Response
     */
    public function submit()
    {
        // 获取请求参数并自动转换字段名
        $data = $this->getInputData('post');

        try {
            // 验证数据
            $this->validate->scene('submit')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 对不同类型调整进行不同验证
        if ($data['adjustment_type'] == MajorAdjustment::TYPE_STOP || $data['adjustment_type'] == MajorAdjustment::TYPE_UPDATE) {
            if (empty($data['major_id'])) {
                return $this->error('原专业ID不能为空');
            }

            // 检查专业是否存在
            $major = Major::find($data['major_id']);
            if (!$major) {
                return $this->error('原专业不存在');
            }
        }

        // 开启事务
        Db::startTrans();
        try {
            // 创建专业调整申请
            $adjustment = new MajorAdjustment();
            $data['apply_time'] = date('Y-m-d H:i:s'); // 设置申请时间
            $data['approval_status'] = MajorAdjustment::APPROVAL_PENDING; // 设置审批状态为待审批

            $adjustment->save($data);

            // 提交事务
            Db::commit();

            return $this->success(['id' => $adjustment->id], '申请提交成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('申请提交失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新专业调整申请
     *
     * @param int $id 专业调整ID
     * @return \think\Response
     */
    public function update($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 获取请求参数并自动转换字段名
        $data = $this->getInputData('put');
        $data['id'] = $id;

        try {
            // 验证数据
            $this->validate->scene('update')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询专业调整申请是否存在
        $adjustment = MajorAdjustment::find($id);
        if (!$adjustment) {
            return $this->error('专业调整申请不存在', null, 404);
        }

        // 只有待审批状态的申请才能更新
        if ($adjustment->approval_status != MajorAdjustment::APPROVAL_PENDING) {
            return $this->error('当前状态不允许更新申请', null, 403);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新专业调整申请
            $adjustment->save($data);

            // 提交事务
            Db::commit();

            return $this->success(['success' => true], '申请更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('申请更新失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 删除专业调整申请
     *
     * @param int $id 专业调整ID
     * @return \think\Response
     */
    public function delete($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询专业调整申请是否存在
        $adjustment = MajorAdjustment::find($id);
        if (!$adjustment) {
            return $this->error('专业调整申请不存在', null, 404);
        }

        // 只有待审批状态的申请才能删除
        if ($adjustment->approval_status != MajorAdjustment::APPROVAL_PENDING) {
            return $this->error('当前状态不允许删除申请', null, 403);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 删除专业调整申请
            $adjustment->delete();

            // 提交事务
            Db::commit();

            return $this->success(['success' => true], '申请删除成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('申请删除失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 撤回专业调整申请
     *
     * @param int $id 专业调整ID
     * @return \think\Response
     */
    public function withdraw($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询专业调整申请是否存在
        $adjustment = MajorAdjustment::find($id);
        if (!$adjustment) {
            return $this->error('专业调整申请不存在', null, 404);
        }

        // 只有待审批状态的申请才能撤回
        if ($adjustment->approval_status != MajorAdjustment::APPROVAL_PENDING) {
            return $this->error('当前状态不允许撤回申请', null, 403);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 删除专业调整申请
            $adjustment->delete();

            // 提交事务
            Db::commit();

            return $this->success(['success' => true], '申请撤回成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('申请撤回失败：' . $e->getMessage(), null, 500);
        }
    }
}
