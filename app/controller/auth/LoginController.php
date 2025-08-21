<?php

declare(strict_types=1);

namespace app\controller\auth;

use app\BaseController;
use app\model\SysUser;
use app\service\JwtService;
use app\validate\LoginValidate;
use think\exception\ValidateException;
use think\facade\Config;
use think\Request;

/**
 * 登录控制器
 */
class LoginController extends BaseController
{
    /**
     * 登录
     *
     * @param Request $request
     * @return \think\Response
     */
    public function login(Request $request)
    {
        // 获取请求参数并验证
        $data = $request->post();

        try {
            validate(LoginValidate::class)->check($data);
        } catch (ValidateException $e) {
            return json([
                'code' => 400,
                'message' => $e->getMessage(),
                'data' => null,
                'request_id' => uniqid()
            ])->code(400);
        }

        // 查询用户
        $user = SysUser::where('username', $data['username'])->find();
        if (!$user) {
            return json([
                'code' => 400,
                'message' => '用户名或密码错误',
                'data' => null,
                'request_id' => uniqid()
            ])->code(400);
        }

        // 验证密码
        if (!$user->verifyPassword($data['password'])) {
            return json([
                'code' => 400,
                'message' => '用户名或密码错误',
                'data' => null,
                'request_id' => uniqid()
            ])->code(400);
        }

        // 账户状态检查
        if ($user->status != 1) {
            return json([
                'code' => 403,
                'message' => '账户已被禁用',
                'data' => null,
                'request_id' => uniqid()
            ])->code(403);
        }

        // 更新登录信息
        $user->login_ip = $request->ip();
        $user->login_time = date('Y-m-d H:i:s');
        $user->save();

        // 生成令牌
        $payload = [
            'uid' => $user->id,
            'username' => $user->username
        ];

        $token = JwtService::createToken($payload, Config::get('jwt.expire_time'));
        $refreshToken = JwtService::createRefreshToken($payload);

        return json([
            'code' => 200,
            'message' => '登录成功',
            'data' => [
                'token' => $token,
                'refresh_token' => $refreshToken,
                'expire_time' => Config::get('jwt.expire_time')
            ],
            'request_id' => uniqid()
        ]);
    }

    /**
     * 刷新令牌
     *
     * @param Request $request
     * @return \think\Response
     */
    public function refreshToken(Request $request)
    {
        $refreshToken = $request->post('refresh_token');
        if (empty($refreshToken)) {
            return json([
                'code' => 400,
                'message' => '刷新令牌不能为空',
                'data' => null,
                'request_id' => uniqid()
            ])->code(400);
        }

        try {
            // 验证刷新令牌
            $payload = JwtService::validateToken($refreshToken);

            // 生成新的令牌
            $newToken = JwtService::createToken([
                'uid' => $payload['uid'],
                'username' => $payload['username']
            ], Config::get('jwt.expire_time'));

            return json([
                'code' => 200,
                'message' => '刷新令牌成功',
                'data' => [
                    'token' => $newToken,
                    'expire_time' => Config::get('jwt.expire_time')
                ],
                'request_id' => uniqid()
            ]);
        } catch (\Exception $e) {
            return json([
                'code' => 401,
                'message' => '刷新令牌无效或已过期',
                'data' => null,
                'request_id' => uniqid()
            ])->code(401);
        }
    }
}
