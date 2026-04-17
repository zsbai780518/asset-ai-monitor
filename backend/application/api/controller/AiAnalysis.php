<?php
// +----------------------------------------------------------------------
// | AI 分析 API 接口
// +----------------------------------------------------------------------

namespace app\api\controller;

use think\facade\Request;
use app\ai\Service\AiAnalysisService;
use Exception;

class AiAnalysis
{
    /**
     * AI 分析服务
     */
    protected $service;
    
    /**
     * 构造函数
     */
    public function __construct()
    {
        $this->service = new AiAnalysisService();
    }
    
    /**
     * 分析单个资产风险
     * 
     * @api POST /api/ai/analysis/risk
     */
    public function risk()
    {
        $assetId = Request::post('asset_id/d', 0);
        $assetType = Request::post('asset_type', '');
        
        if (!$assetId || !$assetType) {
            return json(['code' => 400, 'msg' => '参数错误']);
        }
        
        try {
            $result = $this->service->analyzeAssetRisk($assetId, $assetType);
            return json(['code' => 200, 'msg' => 'success', 'data' => $result]);
        } catch (Exception $e) {
            return json(['code' => 500, 'msg' => $e->getMessage()]);
        }
    }
    
    /**
     * 批量分析资产风险
     * 
     * @api POST /api/ai/analysis/batch-risk
     */
    public function batchRisk()
    {
        $assets = Request::post('assets/a', []);
        
        if (empty($assets)) {
            return json(['code' => 400, 'msg' => '参数错误']);
        }
        
        try {
            $results = $this->service->batchAnalyzeRisk($assets);
            return json(['code' => 200, 'msg' => 'success', 'data' => $results]);
        } catch (Exception $e) {
            return json(['code' => 500, 'msg' => $e->getMessage()]);
        }
    }
    
    /**
     * 生成日报
     * 
     * @api POST /api/ai/report/daily
     */
    public function dailyReport()
    {
        $date = Request::post('date', date('Y-m-d'));
        
        try {
            $result = $this->service->generateDailyReport($date);
            return json(['code' => 200, 'msg' => 'success', 'data' => $result]);
        } catch (Exception $e) {
            return json(['code' => 500, 'msg' => $e->getMessage()]);
        }
    }
    
    /**
     * 生成周报
     * 
     * @api POST /api/ai/report/weekly
     */
    public function weeklyReport()
    {
        $startDate = Request::post('start_date', '');
        $endDate = Request::post('end_date', '');
        
        if (!$startDate || !$endDate) {
            return json(['code' => 400, 'msg' => '参数错误']);
        }
        
        try {
            $result = $this->service->generateWeeklyReport($startDate, $endDate);
            return json(['code' => 200, 'msg' => 'success', 'data' => $result]);
        } catch (Exception $e) {
            return json(['code' => 500, 'msg' => $e->getMessage()]);
        }
    }
    
    /**
     * 生成月报
     * 
     * @api POST /api/ai/report/monthly
     */
    public function monthlyReport()
    {
        $yearMonth = Request::post('year_month', date('Y-m'));
        
        try {
            $result = $this->service->generateMonthlyReport($yearMonth);
            return json(['code' => 200, 'msg' => 'success', 'data' => $result]);
        } catch (Exception $e) {
            return json(['code' => 500, 'msg' => $e->getMessage()]);
        }
    }
    
    /**
     * 获取分析历史
     * 
     * @api GET /api/ai/analysis/history
     */
    public function history()
    {
        $assetId = Request::get('asset_id/d', 0);
        $assetType = Request::get('asset_type', '');
        $limit = Request::get('limit/d', 20);
        
        $query = \think\facade\Db::name('ai_analysis_result')
            ->order('created_at', 'desc')
            ->limit($limit);
        
        if ($assetId) {
            $query->where('asset_id', $assetId);
        }
        
        if ($assetType) {
            $query->where('asset_type', $assetType);
        }
        
        $list = $query->select();
        
        return json(['code' => 200, 'msg' => 'success', 'data' => $list]);
    }
    
    /**
     * 获取报告列表
     * 
     * @api GET /api/ai/report/list
     */
    public function reportList()
    {
        $type = Request::get('type', '');
        $limit = Request::get('limit/d', 20);
        
        $query = \think\facade\Db::name('ai_report')
            ->order('report_date', 'desc')
            ->limit($limit);
        
        if ($type) {
            $query->where('report_type', $type);
        }
        
        $list = $query->select();
        
        return json(['code' => 200, 'msg' => 'success', 'data' => $list]);
    }
    
    /**
     * 获取报告详情
     * 
     * @api GET /api/ai/report/detail/:id
     */
    public function reportDetail($id)
    {
        $report = \think\facade\Db::name('ai_report')->where('id', $id)->find();
        
        if (!$report) {
            return json(['code' => 404, 'msg' => '报告不存在']);
        }
        
        return json(['code' => 200, 'msg' => 'success', 'data' => $report]);
    }
}
