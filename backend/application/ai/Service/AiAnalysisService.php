<?php
// +----------------------------------------------------------------------
// | AI 服务层 - 封装 AI Gateway 供业务层调用
// +----------------------------------------------------------------------

namespace app\ai\Service;

use app\ai\Gateway;
use app\ai\Engine\RiskEngine;
use app\ai\Engine\ReportEngine;
use app\ai\Engine\PredictEngine;
use think\facade\Db;
use Exception;

/**
 * AI 分析服务
 */
class AiAnalysisService
{
    /**
     * AI Gateway 实例
     */
    protected $gateway;
    
    /**
     * 构造函数
     */
    public function __construct()
    {
        $this->gateway = new Gateway();
    }
    
    /**
     * 分析资产风险
     * 
     * @param int $assetId 资产 ID
     * @param string $assetType 资产类型
     * @param array $events 监测事件
     * @return array 分析结果
     */
    public function analyzeAssetRisk(int $assetId, string $assetType, array $events = []): array
    {
        // 1. 获取资产数据
        $assetData = $this->getAssetData($assetId, $assetType);
        
        if (!$assetData) {
            throw new Exception("资产不存在");
        }
        
        // 2. 调用 AI 分析
        $result = $this->gateway->assessRisk($assetType, $assetData, $events);
        
        // 3. 保存分析结果
        $this->saveAnalysisResult($assetId, $assetType, 'risk_analysis', $result);
        
        return $result;
    }
    
    /**
     * 批量分析资产风险
     */
    public function batchAnalyzeRisk(array $assets): array
    {
        $results = [];
        foreach ($assets as $asset) {
            try {
                $results[$asset['id']] = $this->analyzeAssetRisk(
                    $asset['id'],
                    $asset['type'],
                    $asset['events'] ?? []
                );
            } catch (Exception $e) {
                $results[$asset['id']] = ['error' => $e->getMessage()];
            }
        }
        return $results;
    }
    
    /**
     * 生成日报
     */
    public function generateDailyReport(string $date = null): array
    {
        if (!$date) {
            $date = date('Y-m-d');
        }
        
        // 1. 收集日报数据
        $data = $this->collectDailyReportData($date);
        
        // 2. 调用 AI 生成报告
        $report = $this->gateway->generateReport('daily', $data);
        
        // 3. 保存报告
        $reportId = $this->saveReport('daily', $date, $report);
        
        return ['id' => $reportId, 'content' => $report];
    }
    
    /**
     * 生成周报
     */
    public function generateWeeklyReport(string $startDate, string $endDate): array
    {
        $data = $this->collectWeeklyReportData($startDate, $endDate);
        $report = $this->gateway->generateReport('weekly', $data);
        $reportId = $this->saveReport('weekly', $startDate, $report);
        return ['id' => $reportId, 'content' => $report];
    }
    
    /**
     * 生成月报
     */
    public function generateMonthlyReport(string $yearMonth): array
    {
        $data = $this->collectMonthlyReportData($yearMonth);
        $report = $this->gateway->generateReport('monthly', $data);
        $reportId = $this->saveReport('monthly', $yearMonth, $report);
        return ['id' => $reportId, 'content' => $report];
    }
    
    /**
     * 获取资产数据
     */
    protected function getAssetData(int $assetId, string $assetType): ?array
    {
        // 根据资产类型查询不同的表
        $tableMap = [
            'trademark' => 'asset_trademark',
            'patent' => 'asset_patent',
            'copyright' => 'asset_copyright',
            'domain' => 'asset_domain',
            'ssl' => 'asset_ssl',
            'website' => 'asset_website',
            'server' => 'asset_server',
        ];
        
        $table = $tableMap[$assetType] ?? null;
        if (!$table) {
            return null;
        }
        
        return Db::name($table)->where('id', $assetId)->find();
    }
    
    /**
     * 保存分析结果
     */
    protected function saveAnalysisResult(int $assetId, string $assetType, string $analysisType, array $result): int
    {
        $data = [
            'asset_id' => $assetId,
            'asset_type' => $assetType,
            'analysis_type' => $analysisType,
            'risk_score' => $result['risk_score'] ?? null,
            'risk_level' => $result['risk_level'] ?? null,
            'ai_suggestion' => $result['suggestions'] ? json_encode($result['suggestions'], JSON_UNESCAPED_UNICODE) : null,
            'raw_response' => $result['raw_content'] ?? null,
            'provider' => $result['_meta']['provider'] ?? null,
            'model' => $result['_meta']['model'] ?? null,
            'token_used' => $result['_meta']['token_used'] ?? null,
            'cost' => $result['_meta']['cost'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
        ];
        
        return Db::name('ai_analysis_result')->insertGetId($data);
    }
    
    /**
     * 保存报告
     */
    protected function saveReport(string $type, string $date, array $report): int
    {
        $data = [
            'report_type' => $type,
            'report_date' => $type === 'monthly' ? $date . '-01' : $date,
            'title' => "AI 监控" . $this->getReportTypeName($type) . " - " . $date,
            'content_md' => $report['content'] ?? null,
            'content_html' => $this->markdownToHtml($report['content'] ?? ''),
            'created_at' => date('Y-m-d H:i:s'),
        ];
        
        return Db::name('ai_report')->insertGetId($data);
    }
    
    /**
     * 获取报告类型名称
     */
    protected function getReportTypeName(string $type): string
    {
        $map = [
            'daily' => '日报',
            'weekly' => '周报',
            'monthly' => '月报',
        ];
        return $map[$type] ?? '报告';
    }
    
    /**
     * Markdown 转 HTML（简化实现）
     */
    protected function markdownToHtml(string $markdown): string
    {
        // TODO: 使用成熟的 Markdown 解析库
        return nl2br(htmlspecialchars($markdown));
    }
    
    /**
     * 收集日报数据
     */
    protected function collectDailyReportData(string $date): array
    {
        // TODO: 从数据库收集数据
        return [
            'report_date' => $date,
            'total_assets' => 0,
            'new_alerts' => 0,
            'pending_tickets' => 0,
            'critical_count' => 0,
            'high_count' => 0,
            'medium_count' => 0,
            'low_count' => 0,
        ];
    }
    
    /**
     * 收集周报数据
     */
    protected function collectWeeklyReportData(string $startDate, string $endDate): array
    {
        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];
    }
    
    /**
     * 收集月报数据
     */
    protected function collectMonthlyReportData(string $yearMonth): array
    {
        return [
            'year_month' => $yearMonth,
        ];
    }
}
