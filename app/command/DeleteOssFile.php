<?php

declare(strict_types=1);

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\input\Argument;
use think\console\input\Option;
use think\console\Output;
use app\service\OssService;

class DeleteOssFile extends Command
{
    protected function configure()
    {
        $this->setName('oss:delete')
            ->setDescription('删除OSS上的指定文件')
            ->addArgument('file', Argument::REQUIRED, '要删除的文件路径')
            ->addOption('force', 'f', Option::VALUE_NONE, '强制删除而不询问确认');
    }

    protected function execute(Input $input, Output $output)
    {
        $file = $input->getArgument('file');
        $force = $input->getOption('force');

        try {
            // 确认删除
            if (!$force) {
                $output->info("您即将删除文件: $file");
                $output->info("确认删除? [y/N]: ");
                $handle = fopen("php://stdin", "r");
                $line = fgets($handle);
                if (trim(strtolower($line)) != 'y') {
                    $output->info("操作已取消");
                    return 0;
                }
                fclose($handle);
            }

            // 执行删除
            $ossService = OssService::getInstance();
            $result = $ossService->deleteFile($file);

            if ($result) {
                $output->info("文件删除成功: $file");
            } else {
                $output->error("文件删除失败: $file");
                return 1;
            }

            return 0;
        } catch (\Exception $e) {
            $output->error('删除失败: ' . $e->getMessage());
            return 1;
        }
    }
}
