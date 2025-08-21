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
 * 专业审批控制器
 */
class MajorApprovalController extends BaseController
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
     * 获取专业审批列表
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
        } else {
            // 默认只显示待审批的
            $query = $query->where('ma.approval_status', MajorAdjustment::APPROVAL_PENDING);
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
     * 获取专业审批详情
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
     * 审批专业调整申请
     *
     * @param int $id 专业调整ID
     * @return \think\Response
     */
    public function approve($id)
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
            $this->validate->scene('approve')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询专业调整申请是否存在
        $adjustment = MajorAdjustment::find($id);
        if (!$adjustment) {
            return $this->error('专业调整申请不存在', null, 404);
        }

        // 只有待审批状态的申请才能审批
        if ($adjustment->approval_status != MajorAdjustment::APPROVAL_PENDING) {
            return $this->error('当前申请已审批，不能重复审批', null, 403);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 设置审批人信息
            $data['approver'] = Request::param('userName', '系统管理员'); // 实际应用中应从会话中获取当前用户名
            $data['approver_id'] = Request::param('userId', 0); // 实际应用中应从会话中获取当前用户ID
            $data['approval_time'] = date('Y-m-d H:i:s');

            // 更新审批状态
            $adjustment->save($data);

            // 如果审批通过，并且是新增或修改专业，则创建或更新专业
            if ($data['approval_status'] == MajorAdjustment::APPROVAL_APPROVED) {
                // 获取新专业数据
                $newMajorData = $adjustment->new_major;

                if ($adjustment->adjustment_type == MajorAdjustment::TYPE_ADD) {
                    // 新增专业
                    $major = new Major();
                    $major->save($newMajorData);
                } elseif ($adjustment->adjustment_type == MajorAdjustment::TYPE_UPDATE && $adjustment->major_id) {
                    // 更新专业
                    $major = Major::find($adjustment->major_id);
                    if ($major) {
                        $major->save($newMajorData);
                    }
                } elseif ($adjustment->adjustment_type == MajorAdjustment::TYPE_STOP && $adjustment->major_id) {
                    // 停办专业 - 设置状态为禁用
                    $major = Major::find($adjustment->major_id);
                    if ($major) {
                        $major->status = Major::STATUS_DISABLED;
                        $major->save();
                    }
                }
            }

            // 提交事务
            Db::commit();

            return $this->success(['success' => true], '审批处理成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('审批处理失败：' . $e->getMessage(), null, 500);
        }
    }
}
