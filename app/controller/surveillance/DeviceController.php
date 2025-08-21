<?php

declare(strict_types=1);

namespace app\controller\surveillance;

use app\BaseController;
use app\model\SurveillanceDevice;

/**
 * 监控设备控制器
 */
class DeviceController extends BaseController
{
    /**
     * 获取默认监控设备信息
     *
     * @return \think\Response
     */
    public function getDefault()
    {
        // 查询默认监控设备
        $device = SurveillanceDevice::where([
            ['is_default', '=', SurveillanceDevice::IS_DEFAULT_YES],
            ['status', '=', SurveillanceDevice::STATUS_ENABLED]
        ])
            ->field('ip, port, username, password')
            ->find();

        // 如果没有默认设备，则返回第一个启用的设备
        if (!$device) {
            $device = SurveillanceDevice::where('status', SurveillanceDevice::STATUS_ENABLED)
                ->field('ip, port, username, password')
                ->order('id', 'ASC')
                ->find();
        }

        // 如果还是没有找到，则返回空对象
        if (!$device) {
            return $this->success([
                'ip' => '',
                'port' => '',
                'username' => '',
                'password' => ''
            ]);
        }

        return $this->success($device);
    }
}
