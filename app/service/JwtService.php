<?php

declare(strict_types=1);

namespace app\service;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use think\Exception;
use think\facade\Config;

/**
 * JWT服务类
 */
class JwtService
{
    /**
     * 生成JWT令牌
     * 
     * @param array $payload JWT载荷数据
     * @param int $expire 过期时间(秒)
     * @return string
     */
    public static function createToken(array $payload, int $expire = 7200)
    {
        $key = Config::get('jwt.secret_key', 'school_management_system');
        $time = time();

        $payload['iat'] = $time;        // 签发时间
        $payload['exp'] = $time + $expire;  // 过期时间
        $payload['nbf'] = $time;        // 生效时间

        return JWT::encode($payload, $key, 'HS256');
    }

    /**
     * 验证令牌
     * 
     * @param string $token JWT令牌
     * @return array 载荷数据
     * @throws Exception
     */
    public static function validateToken(string $token)
    {
        $key = Config::get('jwt.secret_key', 'school_management_system');
        try {
            $decoded = JWT::decode($token, new Key($key, 'HS256'));
            return (array) $decoded;
        } catch (\Exception $e) {
            throw new Exception('Invalid token: ' . $e->getMessage(), 401);
        }
    }

    /**
     * 从请求头获取令牌
     * 
     * @param \think\Request $request 请求对象
     * @return string|null
     */
    public static function getRequestToken($request)
    {
        $authorization = $request->header('Authorization');
        if (!$authorization) {
            return null;
        }

        if (preg_match('/^Bearer\s+(\S+)$/', $authorization, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * 创建刷新令牌
     * 
     * @param array $payload JWT载荷数据
     * @return string
     */
    public static function createRefreshToken(array $payload)
    {
        // 刷新令牌过期时间设置为7天
        return self::createToken($payload, 7 * 24 * 3600);
    }
}
