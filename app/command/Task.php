<?php

declare(strict_types=1);

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;

class Task extends Command
{
    protected function configure()
    {
        $this->setName('cron:task')
            ->setDescription('执行定时任务');
    }

    protected function execute(Input $input, Output $output)
    {
        $output->writeln('开始执行定时任务...');

        // 清理超过30天的孤儿文件
        $output->writeln('执行清理孤儿文件任务...');
        $this->app->console->call('clean:orphan-files', [
            '--days' => 30
        ]);

        // 可以添加其他定时任务

        $output->writeln('定时任务执行完成');
    }
}
