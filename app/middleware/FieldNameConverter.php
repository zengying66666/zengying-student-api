<?php

declare(strict_types=1);

namespace app\middleware;

use Closure;
use think\Request;
use think\Response;
use app\common\FieldMapper;

/**
 * 字段命名转换中间件
 * 将请求中的驼峰命名字段转换为下划线命名字段
 */
class FieldNameConverter
{
    /**
     * 处理请求
     *
     * @param Request $request 请求对象
     * @param Closure $next 中间件闭包
     * @return Response 响应对象
     */
    public function handle(Request $request, Closure $next)
    {
        // 获取请求方法
        $method = strtoupper($request->method());

        // POST和PUT请求需要转换字段名
        if (in_array($method, ['POST', 'PUT'])) {
            // 处理请求数据
            if (strpos($request->header('Content-Type') ?: '', 'application/json') !== false) {
                // 处理JSON请求
                $content = $request->getContent();
                if (!empty($content)) {
                    $data = json_decode($content, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
                        // 转换字段名
                        $convertedData = FieldMapper::convertArrayKeysToSnake($data);

                        // 将转换后的数据合并到原始输入中
                        $request->post($convertedData);
                    }
                }
            } else {
                // 处理表单请求
                $postData = $method === 'POST' ? $request->post() : [];
                $putData = $method === 'PUT' ? $request->put() : [];

                $data = array_merge($postData, $putData);
                if (!empty($data)) {
                    // 转换字段名
                    $convertedData = FieldMapper::convertArrayKeysToSnake($data);

                    // 重新设置请求数据
                    if ($method === 'POST') {
                        $request->post($convertedData);
                    } else {
                        $request->post($convertedData); // ThinkPHP中put数据也可通过post设置
                    }
                }
            }
        }

        // 执行后续中间件和控制器操作
        return $next($request);
    }
}
