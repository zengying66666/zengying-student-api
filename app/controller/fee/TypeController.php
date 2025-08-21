<?php

declare(strict_types=1);

namespace app\controller\fee;

use app\BaseController;
use app\model\FeeType;
use app\validate\FeeType as FeeTypeValidate;
use think\exception\ValidateException;
use think\facade\Request;
use think\Response;

/**
 * 费用类型控制器
 */
class TypeController extends BaseController
{
    /**
     * 获取费用类型列表
     *
     * @return Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('page', 1, 'intval');
        $limit = Request::param('limit', 10, 'intval');
        $keywords = Request::param('keywords', '', 'trim');

        // 构建查询
        $query = FeeType::where('is_deleted', 0);

        // 应用搜索条件
        if (!empty($keywords)) {
            $query->where('name', 'like', "%{$keywords}%");
        }

        // 获取总记录数
        $total = $query->count();

        // 获取分页数据
        $list = $query->page($page, $limit)
            ->order('id', 'desc')
            ->select()
            ->toArray();

        // 返回结果
        return $this->success([
            'list' => $list,
            'total' => $total
        ]);
    }

    /**
     * 获取费用类型详情
     *
     * @param int $id 费用类型ID
     * @return Response
     */
    public function read($id)
    {
        // 查询费用类型
        $feeType = FeeType::where('id', $id)
            ->where('is_deleted', 0)
            ->find();

        if (!$feeType) {
            return $this->error('费用类型不存在', null, 404);
        }

        // 返回结果
        return $this->success($feeType);
    }

    /**
     * 新增费用类型
     *
     * @return Response
     */
    public function save()
    {
        // 获取请求数据并自动转换字段名
        $data = $this->getInputData('post');


        // 设置添加人（实际应用中应从登录用户中获取）
        $data['creator'] = $data['creator'] ?? '管理员';

        // 验证数据
        try {
            validate(FeeTypeValidate::class)
                ->scene('add')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 创建费用类型
        $feeType = new FeeType();
        $feeType->save($data);

        // 返回结果
        return $this->success($feeType, '添加成功');
    }

    /**
     * 更新费用类型
     *
     * @param int $id 费用类型ID
     * @return Response
     */
    public function update($id)
    {
        // 获取请求数据并自动转换字段名
        $data = $this->getInputData('put');
        $data['id'] = $id;

        // 验证数据
        try {
            validate(FeeTypeValidate::class)
                ->scene('edit')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询费用类型是否存在
        $feeType = FeeType::where('id', $id)
            ->where('is_deleted', 0)
            ->find();

        if (!$feeType) {
            return $this->error('费用类型不存在', null, 404);
        }

        // 更新费用类型
        $feeType->save($data);

        // 返回结果
        return $this->success(null, '更新成功');
    }

    /**
     * 删除费用类型
     *
     * @param int $id 费用类型ID
     * @return Response
     */
    public function delete($id)
    {
        // 验证参数
        try {
            validate(FeeTypeValidate::class)
                ->scene('delete')
                ->check(['id' => $id]);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询费用类型是否存在
        $feeType = FeeType::where('id', $id)
            ->where('is_deleted', 0)
            ->find();

        if (!$feeType) {
            return $this->error('费用类型不存在', null, 404);
        }

        // 逻辑删除
        $feeType->softDelete();

        // 返回结果
        return $this->success(null, '删除成功');
    }

    /**
     * 获取费用类型下拉选项
     *
     * @return Response
     */
    public function options()
    {
        // 查询有效的费用类型
        $types = FeeType::where('is_deleted', 0)
            ->field('id, name')
            ->order('id', 'desc')
            ->select();

        // 格式化为前端下拉框需要的格式
        $options = [];
        foreach ($types as $type) {
            $options[] = [
                'label' => $type['name'],
                'value' => $type['id']
            ];
        }

        // 返回结果
        return $this->success($options);
    }
}
