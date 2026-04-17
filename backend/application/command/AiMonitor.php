<?php
// +----------------------------------------------------------------------
// | AI 监测定时任务命令
// +----------------------------------------------------------------------
// | 用法：php think ai:monitor
// +----------------------------------------------------------------------

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Db;
use app\ai\Service\AiAnalysisService;
use Exception;

class AiMonitor extends Command
{
    /**
     * AI 分析服务
     */
    protected $analysisService;
    
    /**
     * 配置命令
     */
    protected function configure()
    {
        $this->setName('ai:monitor')
             ->addArgument('action', \think\console\input\Argument::OPTIONAL, '执行动作：risk/report/all', 'all')
             ->setDescription('执行 AI 自动化监测任务');
    }
    
    /**
     * 执行命令
     */
    protected function execute(Input $input, Output $output)
    {
        $this->analysisService = new AiAnalysisService();
        $action = $input->getArgument('action');
        
        $output->writeln("<info>开始执行 AI 监测任务 - {$action}</info>");
        $startTime = time();
        
        try {
            switch ($action) {
                case 'risk':
                    $this->executeRiskAnalysis($output);
                    break;
                case 'report':
                    $this->executeReportGeneration($output);
                    break;
                case 'all':
                default:
                    $this->executeRiskAnalysis($output);
                    $this->executeReportGeneration($output);
                    break;
            }
            
            $duration = time() - $startTime;
            $output->writeln("<info>任务执行完成，耗时：{$duration}秒</info>");
            
        } catch (Exception $e) {
            $output->writeln("<error>任务执行失败：{$e->getMessage()}</error>");
            return 1;
        }
        
        return 0;
    }
    
    /**
     * 执行风险分析
     */
    protected function executeRiskAnalysis(Output $output)
    {
        $output->writeln("开始执行资产风险分析...");
        
        // 1. 获取需要分析的资产（到期前 90 天的资产）
        $assets = $this->getAssetsNeedAnalysis();
        $output->writeln("找到 {$assets->count()} 个需要分析的资产");
        
        $successCount = 0;
        $failCount = 0;
        
        foreach ($assets as $asset) {
            try {
                $this->analysisService->analyzeAssetRisk(
                    $asset['id'],
                    $asset['type'],
                    $this->getAssetEvents($asset['id'], $asset['type'])
                );
                $successCount++;
                $output->writeln("  ✓ {$asset['type']}:{$asset['id']} 分析成功");
            } catch (Exception $e) {
                $failCount++;
                $output->writeln("  ✗ {$asset['type']}:{$asset['id']} 分析失败：{$e->getMessage()}");
            }
        }
        
        $output->writeln("风险分析完成：成功 {$successCount} 个，失败 {$failCount} 个");
    }
    
    /**
     * 执行报告生成
     */
    protected function executeReportGeneration(Output $output)
    {
        $output->writeln("开始生成 AI 监控报告...");
        
        // 1. 生成日报
        try {
            $result = $this->analysisService->generateDailyReport();
            $output->writeln("  ✓ 日报生成成功 (ID: {$result['id']})");
        } catch (Exception $e) {
            $output->writeln("  ✗ 日报生成失败：{$e->getMessage()}");
        }
        
        // 2. 如果是周一，生成周报
        if (date('N') == 1) {
            $lastMonday = date('Y-m-d', strtotime('last monday'));
            $today = date('Y-m-d');
            
            try {
                $result = $this->analysisService->generateWeeklyReport($lastMonday, $today);
                $output->writeln("  ✓ 周报生成成功 (ID: {$result['id']})");
            } catch (Exception $e) {
                $output->writeln("  ✗ 周报生成失败：{$e->getMessage()}");
            }
        }
        
        // 3. 如果是月初，生成月报
        if (date('d') == 1) {
            $lastMonth = date('Y-m', strtotime('last month'));
            
            try {
                $result = $this->analysisService->generateMonthlyReport($lastMonth);
                $output->writeln("  ✓ 月报生成成功 (ID: {$result['id']})");
            } catch (Exception $e) {
                $output->writeln("  ✗ 月报生成失败：{$e->getMessage()}");
            }
        }
    }
    
    /**
     * 获取需要分析的资产
     */
    protected function getAssetsNeedAnalysis()
    {
        // 获取到期前 90 天内的资产
        $ninetyDaysLater = date('Y-m-d', strtotime('+90 days'));
        
        $assetTypes = ['trademark', 'patent', 'copyright', 'domain', 'ssl'];
        $assets = [];
        
        foreach ($assetTypes as $type) {
            $table = 'asset_' . $type;
            $typeAssets = Db::name($table)
                ->where('expiry_date', '<=', $ninetyDaysLater)
                ->where('status', 'active')
                ->field('id,' . $type . ' as type')
                ->select();
            
            foreach ($typeAssets as $asset) {
                $asset['type'] = $type;
                $assets[] = $asset;
            }
        }
        
        return collect($assets);
    }
    
    /**
     * 获取资产相关事件
     */
    protected function getAssetEvents(int $assetId, string $assetType): array
    {
        // TODO: 从监测记录表获取事件
        return [];
    }
}
