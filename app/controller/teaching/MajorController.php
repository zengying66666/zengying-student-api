<?php

declare(strict_types=1);

namespace app\controller\teaching;

use app\BaseController;
use app\model\Major;
use app\model\Grade;
use app\validate\Major as MajorValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Request;

/**
 * 专业管理控制器
 */
class MajorController extends BaseController
{
    /**
     * 专业验证器
     * @var MajorValidate
     */
    protected $validate;

    /**
     * 初始化
     */
    protected function initialize()
    {
        parent::initialize();
        $this->validate = new MajorValidate();
    }

    /**
     * 获取专业列表
     *
     * @return \think\Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('pageNum', 1, 'intval');
        $pageSize = Request::param('pageSize', 10, 'intval');
        $keywords = Request::param('keywords', '', 'trim');
        $gradeId = Request::param('gradeId', '', 'intval');
        $status = Request::param('status', '', 'intval');

        // 构建查询
        $query = Major::alias('m')
            ->join('grade g', 'm.grade_id = g.id', 'left')
            ->field('m.*, g.name as grade_name')
            ->order('m.id DESC');

        // 应用筛选条件
        if (!empty($keywords)) {
            $query = $query->where(function ($q) use ($keywords) {
                $q->where('m.name', 'like', "%{$keywords}%")
                    ->whereOr('m.code', 'like', "%{$keywords}%")
                    ->whereOr('m.parent_major', 'like', "%{$keywords}%");
            });
        }

        if (!empty($gradeId)) {
            $query = $query->where('m.grade_id', $gradeId);
        }

        if ($status !== '') {
            $query = $query->where('m.status', $status);
        }

        // 获取总记录数
        $total = $query->count();

        // 获取分页数据
        $list = $query->page($page, $pageSize)
            ->select()
            ->each(function ($item) {
                $item['status_text'] = $item->status_text;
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
     * 获取专业详情
     *
     * @param int $id 专业ID
     * @return \think\Response
     */
    public function read($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询专业详情
        $major = Major::alias('m')
            ->join('grade g', 'm.grade_id = g.id', 'left')
            ->field('m.*, g.name as grade_name')
            ->where('m.id', $id)
            ->find();

        if (!$major) {
            return $this->error('专业不存在', null, 404);
        }

        // 添加状态文本
        $major['status_text'] = $major->status_text;

        // 返回结果
        return $this->success($major);
    }

    /**
     * 新增专业
     *
     * @return \think\Response
     */
    public function save()
    {
        // 获取请求参数并自动转换字段名
        $data = $this->getInputData('post');

        try {
            // 验证数据
            $this->validate->scene('save')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查年级是否存在
        $grade = Grade::find($data['grade_id']);
        if (!$grade) {
            return $this->error('所选年级不存在');
        }

        // 开启事务
        Db::startTrans();
        try {
            // 创建专业
            $major = new Major();
            // 默认状态为启用
            if (!isset($data['status'])) {
                $data['status'] = Major::STATUS_ENABLED;
            }
            $major->save($data);

            // 提交事务
            Db::commit();

            return $this->success(['id' => $major->id], '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('添加失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新专业
     *
     * @return \think\Response
     */
    public function update()
    {
        // 获取请求参数并自动转换字段名
        $data = $this->getInputData('put');

        try {
            // 验证数据
            $this->validate->scene('update')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询专业是否存在
        $major = Major::find($data['id']);
        if (!$major) {
            return $this->error('专业不存在', null, 404);
        }

        // 检查年级是否存在
        $grade = Grade::find($data['grade_id']);
        if (!$grade) {
            return $this->error('所选年级不存在');
        }

        // 如果名称变更，检查是否存在重名
        if ($data['name'] != $major->name) {
            $exists = Major::where('name', $data['name'])->where('id', '<>', $data['id'])->find();
            if ($exists) {
                return $this->error('专业名称已存在', null, 400);
            }
        }

        // 如果代码变更，检查是否存在重复
        if ($data['code'] != $major->code) {
            $exists = Major::where('code', $data['code'])->where('id', '<>', $data['id'])->find();
            if ($exists) {
                return $this->error('专业代码已存在', null, 400);
            }
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新专业
            $major->save($data);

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
     * 更新指定专业的状态
     *
     * @param int $id 专业ID
     * @return \think\Response
     */
    public function updateStatusById($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 获取请求参数
        $data = $this->getInputData('put');

        if (!isset($data['status']) || !in_array($data['status'], [0, 1])) {
            return $this->error('状态参数错误');
        }

        // 查询专业是否存在
        $major = Major::find($id);
        if (!$major) {
            return $this->error('专业不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新专业状态
            $major->status = $data['status'];
            $major->save();

            // 提交事务
            Db::commit();

            return $this->success(['success' => true], '状态更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('状态更新失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 删除专业
     *
     * @param int $id 专业ID
     * @return \think\Response
     */
    public function delete($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询专业是否存在
        $major = Major::find($id);
        if (!$major) {
            return $this->error('专业不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 删除专业
            $major->delete();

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
     * 更新专业状态
     *
     * @return \think\Response
     */
    public function updateStatus()
    {
        // 获取请求参数并自动转换字段名
        $data = $this->getInputData('put');

        try {
            // 验证数据
            $this->validate->scene('updateStatus')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询专业是否存在
        $major = Major::find($data['id']);
        if (!$major) {
            return $this->error('专业不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新专业状态
            $major->status = $data['status'];
            $major->save();

            // 提交事务
            Db::commit();

            return $this->success(['success' => true], '状态更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('状态更新失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 获取专业选项
     * 
     * @return \think\Response
     */
    public function options()
    {
        // 查询所有启用状态的专业
        $majors = Major::where('status', Major::STATUS_ENABLED)
            ->field('id, name, grade_id')
            ->select();

        // 转换成前端下拉框需要的label-value格式
        $options = [];
        foreach ($majors as $item) {
            $options[] = [
                'label' => $item['name'],
                'value' => $item['id'],
                'grade_id' => $item['grade_id']
            ];
        }

        return $this->success($options);
    }

    /**
     * 获取年级选项
     * 
     * @return \think\Response
     */
    public function gradeOptions()
    {
        // 查询所有启用状态的年级
        $grades = Grade::where('status', Grade::STATUS_ENABLED)
            ->field('id, name')
            ->select();

        return $this->success([
            'list' => $grades
        ]);
    }
}
