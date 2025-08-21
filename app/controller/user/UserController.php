<?php

declare(strict_types=1);

namespace app\controller\user;

use app\BaseController;
use think\facade\Db;
use think\facade\Request;
use think\facade\Session;
use think\facade\Cache;
use app\model\SysUser;
use app\model\SysRole;
use think\facade\Config;
use think\facade\Validate;
use app\middleware\Auth;

/**
 * 用户控制器
 * 
 * 该控制器依赖于全局CheckAuth中间件进行JWT身份验证
 * 获取当前登录用户的信息和角色权限
 */
class UserController extends BaseController
{
    /**
     * 获取当前登录用户信息
     * 
     * @return \think\Response
     */
    public function getCurrentUser()
    {
        // 从请求头或Session中获取当前用户ID
        $userId = $this->getUserId();

        if (!$userId) {
            return $this->error('未登录或登录已过期', 401);
        }

        try {
            // 查询用户信息
            $user = Db::name('sys_user')
                ->alias('u')
                ->field('u.id, u.username, u.realname, u.avatar, u.email, u.mobile, u.status, u.department_id, u.position, u.id_card')
                ->where('u.id', $userId)
                ->where('u.status', 1)
                ->find();

            if (!$user) {
                return $this->error('用户不存在或已禁用', 404);
            }

            // 查询用户角色
            $roles = Db::name('sys_user_role')
                ->alias('ur')
                ->join('sys_role r', 'ur.role_id = r.id')
                ->where('ur.user_id', $userId)
                ->where('r.status', 1)
                ->column('r.role_key');

            // 获取用户类型文本
            $data = [
                'id' => $user['id'],
                'username' => $user['username'],
                'realname' => $user['realname'] ?? '',
                'avatar' => $user['avatar'] ?? '',
                'email' => $user['email'] ?? '',
                'mobile' => $user['mobile'] ?? '',
                'position' => $user['position'] ?? '',
                'id_card' => $user['id_card'] ?? '',
                'roles' => $roles,
            ];

            return $this->success($data);
        } catch (\Exception $e) {
            return $this->error('获取用户信息失败：' . $e->getMessage());
        }
    }

    /**
     * 获取当前用户ID
     * 
     * @return int|null
     */
    protected function getUserId()
    {
        // 直接从请求对象中获取中间件设置的用户信息
        $userInfo = request()->userInfo;
        if ($userInfo && isset($userInfo['uid'])) {
            return $userInfo['uid'];
        }

        // 从JWT Token中获取
        $token = Request::header('Authorization');
        if ($token) {
            $token = str_replace('Bearer ', '', $token);
            // 使用JwtService验证并解析token
            try {
                $payload = \app\service\JwtService::validateToken($token);
                return $payload['uid'] ?? null;
            } catch (\Exception $e) {
                return null;
            }
        }

        // 或从Session中获取（如果使用Session认证）
        return Session::get('user_id');
    }

    /**
     * 成功响应
     * 
     * @param mixed $data 响应数据
     * @param string $message 响应消息
     * @param int $code 响应状态码
     * @return \think\Response
     */
    protected function success($data = [], $message = 'success', $code = 200)
    {
        return json([
            'code' => $code,
            'data' => $data,
            'message' => $message,
            'request_id' => Request::instance()->id ?? uniqid()
        ]);
    }

    /**
     * 错误响应
     * 
     * @param string $message 错误消息
     * @param int $code 错误状态码
     * @param mixed $data 错误数据
     * @return \think\Response
     */
    protected function error($message = 'error', $code = 400, $data = [])
    {
        return json([
            'code' => $code,
            'data' => $data,
            'message' => $message,
            'request_id' => Request::instance()->id ?? uniqid()
        ]);
    }
}
