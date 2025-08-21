<?php

declare(strict_types=1);

namespace app\middleware;

use Closure;
use think\Request;
use think\Response;

/**
 * 跨域请求中间件
 * @package app\middleware
 */
class AllowCors
{
    /**
     * 处理请求
     *
     * @param Request $request 请求对象
     * @param Closure $next 闭包
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 获取当前请求的源域
        $origin = $request->header('origin');

        // 获取配置的允许跨域域名
        $allowOrigin = config('cors.allow_origin', ['*']);

        // 判断当前域名是否在允许列表中
        $allowCurrentOrigin = '*';
        if (in_array('*', $allowOrigin)) {
            $allowCurrentOrigin = $origin ?: '*';
        } elseif ($origin && in_array($origin, $allowOrigin)) {
            $allowCurrentOrigin = $origin;
        }

        // 获取配置信息
        $allowHeaders = config('cors.allow_headers', 'Authorization, Content-Type, If-Match, If-Modified-Since, If-None-Match, If-Unmodified-Since, X-Requested-With, X-Token, X-CSRF-TOKEN');
        $allowMethods = config('cors.allow_methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
        $allowCredentials = config('cors.allow_credentials', true) ? 'true' : 'false';
        $maxAge = (string)config('cors.max_age', 86400);
        $exposeHeaders = config('cors.expose_headers', 'Content-Disposition, Content-Length, X-Total-Count');
        $autoOptions = config('cors.auto_options', true);

        // 如果是OPTIONS预检请求，并且配置了自动处理OPTIONS请求
        if ($request->method(true) == 'OPTIONS' && $autoOptions) {
            $response = Response::create('', 'html', 204);
        } else {
            // 如果不是预检请求或不自动处理OPTIONS，则执行后续操作
            $response = $next($request);
        }

        // 设置跨域头信息
        $corsHeaders = [
            'Access-Control-Allow-Origin' => $allowCurrentOrigin,
            'Access-Control-Allow-Headers' => $allowHeaders,
            'Access-Control-Allow-Methods' => $allowMethods,
            'Access-Control-Allow-Credentials' => $allowCredentials,
            'Access-Control-Max-Age' => $maxAge,
            'Access-Control-Expose-Headers' => $exposeHeaders,
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Vary' => 'Origin',
        ];

        // 设置所有头信息，使用数组形式一次性设置
        $response->header($corsHeaders);

        // 如果设置为允许所有域名跨域，且启用了凭证支持，则需要精确指定Origin
        if ($allowCredentials === 'true' && $origin) {
            // 单独处理特定头信息时，使用数组形式
            $response->header(['Access-Control-Allow-Origin' => $origin]);
        }

        return $response;
    }
}
