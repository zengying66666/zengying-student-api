<?php

declare(strict_types=1);

namespace app\middleware;

use app\service\JwtService;
use think\Exception;
use think\facade\Config;
use think\facade\Log;
use think\Response;

/**
 * JWT认证中间件
 */
class CheckAuth
{
    /**
     * 处理请求
     *
     * @param \think\Request $request
     * @param \Closure $next
     * @return Response
     */
    public function handle($request, \Closure $next)
    {
        // 检查请求路径是否需要身份认证
        $path = $request->pathinfo();
        $excludeRoutes = Config::get('jwt.exclude_routes', []);

        if (in_array('/' . $path, $excludeRoutes)) {
            return $next($request);
        }

        try {
            // 从请求头获取token
            $token = JwtService::getRequestToken($request);
            if (empty($token)) {
                throw new Exception('Unauthorized access: Token not provided', 401);
            }

            // 验证token
            $payload = JwtService::validateToken($token);

            // 将用户信息添加到请求对象中
            $request->userInfo = $payload;

            return $next($request);
        } catch (Exception $e) {
            // 记录错误
            Log::error('JWT Authentication Error: ' . $e->getMessage());

            // 返回401错误
            return json([
                'code' => 401,
                'message' => $e->getMessage(),
                'data' => null,
                'request_id' => uniqid()
            ])->code(401);
        }
    }
}
