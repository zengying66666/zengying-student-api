<?php

namespace app\controller;

use app\BaseController;
use app\model\GradeInfo;
use think\facade\Cache;
use think\response\Json;

class GradeController extends BaseController
{
    /**
     * 获取年级列表
     */
    public function list(): Json
    {
        // 尝试从缓存获取数据
        $cacheKey = 'grade_list';
        if (Cache::has($cacheKey)) {
            $data = Cache::get($cacheKey);
        } else {
            // 查询所有年级
            $data = GradeInfo::field('id,name')
                ->select()
                ->toArray();

            // 转换为驼峰命名
            foreach ($data as &$item) {
                $item = $this->convertToCamelCase($item);
            }

            // 缓存结果，有效期1天
            Cache::set($cacheKey, $data, 86400);
        }

        return json([
            'code' => 0,
            'data' => $data,
            'message' => 'success',
            'request_id' => $this->generateRequestId()
        ]);
    }

    /**
     * 生成请求ID
     */
    private function generateRequestId(): string
    {
        return uniqid() . mt_rand(1000, 9999);
    }

    /**
     * 将下划线命名转为驼峰命名
     */
    private function convertToCamelCase(array $data): array
    {
        $result = [];
        foreach ($data as $key => $value) {
            $newKey = lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $key))));
            $result[$newKey] = $value;
        }
        return $result;
    }
}
