<?php

declare(strict_types=1);

namespace app\controller\student;

use app\BaseController;
use app\model\FeeRecord as FeeRecordModel;
use app\model\FeeType;
use app\model\ClassModel;
use app\validate\FeeRecord as FeeRecordValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Request;

/**
 * 学生收费记录控制器
 */
class FeeRecord extends BaseController
{
    /**
     * 收费记录验证器
     * @var FeeRecordValidate
     */
    protected $validate;

    /**
     * 当前用户名
     * @var string
     */
    protected $userName;

    /**
     * 构造函数
     */
    public function initialize()
    {
        parent::initialize();
        $this->validate = new FeeRecordValidate();
        // 初始化当前用户名
        $this->userName = request()->userInfo['username'] ?? '系统管理员';
    }

    /**
     * 获取收费记录列表
     * 
     * @return \think\Response
     */
    public function list()
    {
        // 获取请求参数
        $pageNum = Request::param('pageNum', 1, 'intval');
        $pageSize = Request::param('pageSize', 10, 'intval');
        $studentName = Request::param('student_name', '', 'trim');
        $classId = Request::param('class_id', '', 'intval');
        $feeTypeId = Request::param('fee_type_id', '', 'intval');
        $financeConfirm = Request::param('finance_confirm', '', 'intval');
        $startTime = Request::param('start_time', '', 'trim');
        $endTime = Request::param('end_time', '', 'trim');

        // 构建查询
        $query = FeeRecordModel::alias('f')
            ->leftJoin('class c', 'f.class_id = c.id')
            ->leftJoin('fee_type ft', 'f.fee_type_id = ft.id')
            ->leftJoin('sys_user u', 'f.operator_id = u.id')
            ->leftJoin('sys_user fc', 'f.finance_confirm_user_id = fc.id')
            ->field('f.*, c.name as class_name, ft.name as fee_type, u.username as operator_name, 
                    fc.username as finance_confirm_user_name');

        // 应用筛选条件
        if (!empty($studentName)) {
            $query->where('f.student_name', 'like', "%{$studentName}%");
        }

        if ($classId !== '') {
            $query->where('f.class_id', $classId);
        }

        if ($feeTypeId !== '') {
            $query->where('f.fee_type_id', $feeTypeId);
        }

        if ($financeConfirm !== '') {
            $query->where('f.finance_confirm', $financeConfirm);
        }

        // 添加时间范围查询
        if (!empty($startTime)) {
            $query->where('f.created_at', '>=', $startTime);
        }

        if (!empty($endTime)) {
            $query->where('f.created_at', '<=', $endTime . ' 23:59:59');
        }

        // 获取总记录数
        $total = $query->count();

        // 获取分页数据
        $list = $query->page($pageNum, $pageSize)
            ->order('f.id DESC')
            ->select()
            ->each(function ($item) {
                $item['payment_method_text'] = $item->payment_method_text;
                $item['finance_confirm_text'] = $item->finance_confirm_text;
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
     * 批量更新财务收费确认状态
     * 
     * @return \think\Response
     */
    public function updateFinanceConfirm()
    {
        // 获取请求参数
        $data = $this->getInputData('put');

        try {
            // 验证数据
            $this->validate->scene('finance_confirm')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查选中的记录是否存在
        $records = FeeRecordModel::whereIn('id', $data['ids'])->select();
        if (count($records) != count($data['ids'])) {
            return $this->error('部分记录不存在');
        }

        // 检查当前的确认状态是否与要设置的状态相同
        $currentStatus = $data['finance_confirm'] == FeeRecordModel::FINANCE_CONFIRM_YES ?
            FeeRecordModel::FINANCE_CONFIRM_YES :
            FeeRecordModel::FINANCE_CONFIRM_NO;

        $wrongStatusCount = FeeRecordModel::whereIn('id', $data['ids'])
            ->where('finance_confirm', $currentStatus)
            ->count();

        if ($wrongStatusCount > 0) {
            $statusText = $currentStatus == FeeRecordModel::FINANCE_CONFIRM_YES ? '已确认' : '未确认';
            return $this->error("选中的记录中有{$wrongStatusCount}个状态已经是{$statusText}，不能重复操作");
        }

        // 开启事务
        Db::startTrans();
        try {
            // 准备更新数据
            $updateData = [
                'finance_confirm' => $data['finance_confirm']
            ];

            // 如果是确认操作，记录确认人和确认时间
            if ($data['finance_confirm'] == FeeRecordModel::FINANCE_CONFIRM_YES) {
                // 获取当前登录用户ID
                $userId = request()->userInfo['uid'] ?? 0;

                $updateData['finance_confirm_user_id'] = $userId;
                $updateData['finance_confirm_time'] = date('Y-m-d H:i:s');
            } else {
                // 取消确认时，清空确认人和确认时间
                $updateData['finance_confirm_user_id'] = null;
                $updateData['finance_confirm_time'] = null;
            }

            // 批量更新财务确认状态
            FeeRecordModel::whereIn('id', $data['ids'])->update($updateData);

            // 提交事务
            Db::commit();

            $message = $data['finance_confirm'] == FeeRecordModel::FINANCE_CONFIRM_YES ?
                '财务收费确认成功' : '取消财务收费确认成功';
            return $this->success(null, $message);
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            return $this->error('财务收费确认状态更新失败: ' . $e->getMessage(), null, 500);
        }
    }
}
