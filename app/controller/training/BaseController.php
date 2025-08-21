<?php

declare(strict_types=1);

namespace app\controller\training;

use app\BaseController as AppBaseController;
use app\model\TrainingBase;
use app\model\TrainingBaseEquipment;
use app\model\Department;
use app\validate\TrainingBase as TrainingBaseValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Request;
use think\Response;

/**
 * 实训基地控制器
 */
class BaseController extends AppBaseController
{
    /**
     * 实训基地验证器
     * @var TrainingBaseValidate
     */
    protected $validate;

    /**
     * 初始化
     */
    protected function initialize()
    {
        parent::initialize();
        $this->validate = new TrainingBaseValidate();
    }

    /**
     * 获取实训基地列表
     *
     * @return Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('page', 1, 'intval');
        $limit = Request::param('limit', 10, 'intval');
        $keywords = Request::param('keywords', '', 'trim');
        $type = Request::param('type', '', 'intval');
        $departmentId = Request::param('departmentId', '', 'intval');

        // 构建查询
        $query = TrainingBase::alias('t')
            ->leftJoin('department d', 't.department_id = d.id')
            ->field('t.*, d.name as department_name')
            ->where('t.is_deleted', 0);

        // 应用筛选条件
        if (!empty($keywords)) {
            $query->where('t.name', 'like', "%{$keywords}%");
        }

        if (!empty($type)) {
            $query->where('t.type', $type);
        }

        if (!empty($departmentId)) {
            $query->where('t.department_id', $departmentId);
        }

        // 获取总记录数
        $total = $query->count();

        // 获取分页数据
        $list = $query->page($page, $limit)
            ->order('t.id', 'desc')
            ->select()
            ->each(function ($item) {
                // 查询关联的设备设施
                $item['equipments'] = TrainingBaseEquipment::where('training_base_id', $item['id'])
                    ->field('id, name, quantity, unit')
                    ->select();

                // 格式化时间
                $item['created_at'] = $item['created_at'];
                $item['updated_at'] = $item['updated_at'];

                // 获取类型文本
                $item['type_text'] = $item->type_text;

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
     * 获取实训基地详情
     *
     * @param int $id 实训基地ID
     * @return Response
     */
    public function read($id)
    {
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询实训基地
        $trainingBase = TrainingBase::alias('t')
            ->leftJoin('department d', 't.department_id = d.id')
            ->field('t.*, d.name as department_name')
            ->where('t.id', $id)
            ->where('t.is_deleted', 0)
            ->find();

        if (!$trainingBase) {
            return $this->error('实训基地不存在', null, 404);
        }

        // 查询关联的设备设施
        $trainingBase['equipments'] = TrainingBaseEquipment::where('training_base_id', $id)
            ->field('id, name, quantity, unit')
            ->select();

        // 格式化时间
        $trainingBase['created_at'] = $trainingBase['created_at'];
        $trainingBase['updated_at'] = $trainingBase['updated_at'];

        // 返回结果
        return $this->success($trainingBase);
    }

    /**
     * 新增实训基地
     *
     * @return Response
     */
    public function save()
    {
        // 获取请求数据并自动转换字段名
        $data = $this->getInputData('post');

        try {
            // 验证数据
            $this->validate->scene('add')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查部门是否存在
        $department = Department::find($data['department_id']);
        if (!$department) {
            return $this->error('所选部门不存在');
        }

        // 开启事务
        Db::startTrans();
        try {
            // 创建实训基地
            $trainingBase = new TrainingBase();
            $trainingBase->save([
                'type' => $data['type'],
                'name' => $data['name'],
                'department_id' => $data['department_id'],
                'introduction' => $data['introduction'],
                'capacity' => $data['capacity'],
            ]);

            // 保存设备设施
            if (!empty($data['equipments'])) {
                $equipments = [];
                foreach ($data['equipments'] as $equipment) {
                    $equipments[] = [
                        'training_base_id' => $trainingBase->id,
                        'name' => $equipment['name'],
                        'quantity' => $equipment['quantity'],
                        'unit' => $equipment['unit'],
                    ];
                }
                (new TrainingBaseEquipment)->saveAll($equipments);
            }

            // 提交事务
            Db::commit();
            return $this->success(['id' => $trainingBase->id], '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('添加失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新实训基地
     *
     * @param int $id 实训基地ID
     * @return Response
     */
    public function update($id)
    {
        // 获取请求数据并自动转换字段名
        $data = $this->getInputData('put');
        $data['id'] = $id;

        try {
            // 验证数据
            $this->validate->scene('edit')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询实训基地是否存在
        $trainingBase = TrainingBase::where('id', $id)
            ->where('is_deleted', 0)
            ->find();

        if (!$trainingBase) {
            return $this->error('实训基地不存在', null, 404);
        }

        // 检查部门是否存在
        $department = Department::find($data['department_id']);
        if (!$department) {
            return $this->error('所选部门不存在');
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新实训基地
            $trainingBase->save([
                'type' => $data['type'],
                'name' => $data['name'],
                'department_id' => $data['department_id'],
                'introduction' => $data['introduction'],
                'capacity' => $data['capacity'],
            ]);

            // 更新设备设施
            // 先删除原有关联
            TrainingBaseEquipment::where('training_base_id', $id)->delete();

            // 添加新关联
            if (!empty($data['equipments'])) {
                $equipments = [];
                foreach ($data['equipments'] as $equipment) {
                    $equipments[] = [
                        'training_base_id' => $id,
                        'name' => $equipment['name'],
                        'quantity' => $equipment['quantity'],
                        'unit' => $equipment['unit'],
                    ];
                }
                (new TrainingBaseEquipment)->saveAll($equipments);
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
     * 删除实训基地
     *
     * @param int $id 实训基地ID
     * @return Response
     */
    public function delete($id)
    {
        // 验证参数
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询实训基地是否存在
        $trainingBase = TrainingBase::where('id', $id)
            ->where('is_deleted', 0)
            ->find();

        if (!$trainingBase) {
            return $this->error('实训基地不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 逻辑删除
            $trainingBase->is_deleted = 1;
            $trainingBase->save();

            // 提交事务
            Db::commit();
            return $this->success(['success' => true], '删除成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('删除失败：' . $e->getMessage(), null, 500);
        }
    }
}
