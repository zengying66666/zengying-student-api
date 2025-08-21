<?php

namespace app\controller\approval;

use app\BaseController;
use app\model\SysRole;
use app\model\SysUser;
use think\facade\Db;
use think\facade\Filesystem;
use think\Request;

class SystemController extends BaseController
{
    /**
     * 获取用户列表
     * @param Request $request
     * @return \think\Response
     */
    public function users(Request $request)
    {
        $keyword = $request->param('keyword', '');

        $query = SysUser::where('status', 1);

        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                $q->where('username', 'like', "%{$keyword}%")
                    ->whereOr('realname', 'like', "%{$keyword}%");
            });
        }

        $list = $query->field('id,realname as name,department_id,position')
            ->limit(100)
            ->select()
            ->toArray();

        // 获取部门信息
        $departmentIds = array_column($list, 'department_id');
        $departments = [];

        if (!empty($departmentIds)) {
            $departments = Db::name('department')
                ->whereIn('id', $departmentIds)
                ->column('name', 'id');
        }

        foreach ($list as &$item) {
            $item['departmentName'] = $departments[$item['department_id']] ?? '';
        }

        return json([
            'code' => 0,
            'message' => '获取成功',
            'data' => $list
        ]);
    }

    /**
     * 获取角色列表
     * @return \think\Response
     */
    public function roles()
    {
        $list = SysRole::where('status', 1)
            ->field('id,name,remark as description')
            ->order('sort', 'asc')
            ->select()
            ->toArray();

        return json([
            'code' => 0,
            'message' => '获取成功',
            'data' => $list
        ]);
    }

    /**
     * 获取部门列表
     * @return \think\Response
     */
    public function departments()
    {
        $list = Db::name('department')
            ->where('status', 1)
            ->field('id,name,parent_id as parentId,manager_name as managerName')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        return json([
            'code' => 0,
            'message' => '获取成功',
            'data' => $list
        ]);
    }

    /**
     * 文件上传
     * @param Request $request
     * @return \think\Response
     */
    public function upload(Request $request)
    {
        $file = $request->file('file');

        if (!$file) {
            return json([
                'code' => 1,
                'message' => '未检测到上传文件'
            ]);
        }

        $validate = \think\facade\Validate::rule([
            'file' => 'fileSize:10240000|fileExt:jpg,jpeg,png,gif,doc,docx,xls,xlsx,pdf'
        ]);

        if (!$validate->check(['file' => $file])) {
            return json([
                'code' => 1,
                'message' => $validate->getError()
            ]);
        }

        try {
            $saveName = Filesystem::disk('public')->putFile('approval', $file);

            if ($saveName) {
                $url = '/storage/' . $saveName;
                return json([
                    'code' => 0,
                    'message' => '上传成功',
                    'data' => [
                        'url' => $url,
                        'name' => $file->getOriginalName(),
                        'size' => $file->getSize()
                    ]
                ]);
            } else {
                return json([
                    'code' => 1,
                    'message' => '上传失败'
                ]);
            }
        } catch (\Exception $e) {
            return json([
                'code' => 1,
                'message' => '上传失败: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * 获取请假类型列表
     * @return \think\Response
     */
    public function leaveTypes()
    {
        $list = \app\model\LeaveType::where('status', 1)
            ->field('id,name,code,max_days,require_proof')
            ->order('id', 'asc')
            ->select()
            ->append(['require_proof_text'])
            ->toArray();

        return json([
            'code' => 0,
            'message' => '获取成功',
            'data' => $list
        ]);
    }
}
