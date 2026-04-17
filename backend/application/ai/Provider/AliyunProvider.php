<?php
// +----------------------------------------------------------------------
// | 阿里云百炼 AI 服务商实现
// +----------------------------------------------------------------------
// | 文档：https://help.aliyun.com/zh/dashscope/
// +----------------------------------------------------------------------

namespace app\ai\Provider;

use Exception;

class AliyunProvider implements ProviderInterface
{
    /**
     * 服务商配置
     */
    protected $config;
    
    /**
     * API 基础 URL
     */
    protected $baseUrl = 'https://dashscope.aliyuncs.com/api/v1';
    
    /**
     * 构造函数
     */
    public function __construct(array $config)
    {
        $this->config = $config;
        if (!empty($config['base_url'])) {
            $this->baseUrl = $config['base_url'];
        }
    }
    
    /**
     * 获取服务商名称
     */
    public function getName(): string
    {
        return '阿里云百炼';
    }
    
    /**
     * 获取配置
     */
    public function getConfig(): array
    {
        return $this->config;
    }
    
    /**
     * 调用 AI 服务
     */
    public function call(string $taskType, array $input, array $options = []): array
    {
        // 1. 获取 Prompt 模板
        $prompt = $this->buildPrompt($taskType, $input);
        
        // 2. 选择模型
        $model = $this->selectModel($taskType, $options);
        
        // 3. 构建请求
        $requestBody = [
            'model' => $model,
            'input' => [
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => $this->getSystemPrompt($taskType)
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ]
            ],
            'parameters' => [
                'temperature' => $options['temperature'] ?? 0.7,
                'max_tokens' => $options['max_tokens'] ?? 2048,
                'result_format' => 'json'
            ]
        ];
        
        // 4. 发送请求
        $response = $this->httpPost('/services/aigc/text-generation/generation', $requestBody);
        
        // 5. 解析响应
        return $this->parseResponse($response, $taskType, $model);
    }
    
    /**
     * 构建 Prompt
     */
    protected function buildPrompt(string $taskType, array $input): string
    {
        // 从数据库或配置读取 Prompt 模板
        $templateCode = $this->getTemplateCode($taskType, $input['asset_type'] ?? null);
        
        // TODO: 从数据库读取模板并替换变量
        // 这里先使用硬编码的模板作为示例
        
        switch ($taskType) {
            case 'risk_analysis':
                return $this->buildRiskAnalysisPrompt($input);
            case 'report':
                return $this->buildReportPrompt($input);
            case 'predict':
                return $this->buildPredictPrompt($input);
            default:
                return json_encode($input, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }
    }
    
    /**
     * 构建风险分析 Prompt
     */
    protected function buildRiskAnalysisPrompt(array $input): string
    {
        $assetType = $input['asset_type'] ?? 'unknown';
        $assetData = $input['asset_data'] ?? [];
        $events = $input['events'] ?? [];
        
        $eventsText = implode("\n", array_map(function($event) {
            return "- {$event['type']}: {$event['description']}";
        }, $events));
        
        // 根据资产类型构建不同的 Prompt
        if ($assetType === 'trademark') {
            return "你是一位专业的知识产权风险分析专家。请分析以下商标资产的风险情况：

商标名称：{$assetData['name']}
商标注册号：{$assetData['registration_number']}
注册类别：{$assetData['class']}
有效期：{$assetData['expiry_date']}
当前状态：{$assetData['status']}

监测到的事件：
{$eventsText}

请完成以下分析：
1. 风险评估（0-100 分）
2. 风险等级（critical/high/medium/low/safe）
3. 主要风险点
4. 处置建议（具体可执行的步骤）
5. 紧急程度（立即/24 小时内/7 天内/定期关注）

请以 JSON 格式输出：
{
    \"risk_score\": 0-100,
    \"risk_level\": \"critical|high|medium|low|safe\",
    \"risk_points\": [\"风险点 1\", \"风险点 2\"],
    \"suggestions\": [\"建议 1\", \"建议 2\"],
    \"urgency\": \"immediate|24h|7d|monitor\",
    \"reasoning\": \"分析推理过程\"
}";
        }
        
        // 通用风险分析 Prompt
        return "你是一位专业的风险分析专家。请分析以下资产的风险情况：

资产类型：{$assetType}
资产信息：" . json_encode($assetData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "

监测到的事件：
{$eventsText}

请完成以下分析：
1. 风险评估（0-100 分）
2. 风险等级（critical/high/medium/low/safe）
3. 主要风险点
4. 处置建议
5. 紧急程度

请以 JSON 格式输出分析结果。";
    }
    
    /**
     * 构建报告生成 Prompt
     */
    protected function buildReportPrompt(array $input): string
    {
        $reportType = $input['report_type'] ?? 'daily';
        $data = $input['data'] ?? [];
        
        return "你是一位专业的企业数字资产监控报告生成专家。请根据以下数据生成一份 AI 监控{$reportType}报告：

【基础数据】
监控资产总数：" . ($data['total_assets'] ?? 0) . "
今日新增预警：" . ($data['new_alerts'] ?? 0) . " 条
待处理工单：" . ($data['pending_tickets'] ?? 0) . " 个

【预警分布】
紧急：" . ($data['critical_count'] ?? 0) . " 条
高危：" . ($data['high_count'] ?? 0) . " 条
中危：" . ($data['medium_count'] ?? 0) . " 条
低危：" . ($data['low_count'] ?? 0) . " 条

请生成一份专业的监控报告，包含：
1. 核心指标概览
2. 紧急风险详情
3. 风险趋势分析
4. 处置建议

要求：语言专业、简洁、易懂，重点突出，建议具体可执行。";
    }
    
    /**
     * 构建预测分析 Prompt
     */
    protected function buildPredictPrompt(array $input): string
    {
        $predictType = $input['predict_type'] ?? 'unknown';
        $historicalData = $input['historical_data'] ?? [];
        $forecastDays = $input['forecast_days'] ?? 30;
        
        return "你是一位专业的数据分析预测专家。请根据以下历史数据预测未来{$forecastDays}天的趋势：

预测类型：{$predictType}
历史数据：" . json_encode($historicalData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "

请完成以下分析：
1. 趋势预测
2. 关键节点预警
3. 建议措施

请以 JSON 格式输出。";
    }
    
    /**
     * 获取系统 Prompt
     */
    protected function getSystemPrompt(string $taskType): string
    {
        $prompts = [
            'risk_analysis' => '你是一位专业的企业数字资产风险分析专家，擅长识别知识产权和线上基础设施的各类风险，并提供可执行的处置建议。你的分析必须准确、专业、有据可依。',
            'report' => '你是一位专业的企业数字资产监控报告撰写专家，擅长将复杂的数据转化为清晰、易懂、 actionable 的报告。你的报告必须结构清晰、重点突出、语言专业。',
            'predict' => '你是一位专业的数据分析和趋势预测专家，擅长从历史数据中发现规律并预测未来趋势。你的预测必须基于数据、逻辑清晰、结论可靠。',
            'auto_action' => '你是一位专业的自动化决策专家，擅长根据预设规则和风险情况判断是否需要自动执行处置动作。你的决策必须谨慎、准确、可追溯。',
        ];
        
        return $prompts[$taskType] ?? '你是一位专业的 AI 助手。';
    }
    
    /**
     * 选择模型
     */
    protected function selectModel(string $taskType, array $options = []): string
    {
        $modelMap = [
            'risk_analysis' => 'qwen-plus',      // 风险分析用较强模型
            'report' => 'qwen-turbo',            // 报告生成用快速模型
            'predict' => 'qwen-plus',            // 预测分析用较强模型
            'auto_action' => 'qwen-turbo',       // 自动决策用快速模型
        ];
        
        return $options['model'] ?? ($modelMap[$taskType] ?? 'qwen-turbo');
    }
    
    /**
     * 获取模板代码
     */
    protected function getTemplateCode(string $taskType, ?string $assetType = null): string
    {
        if ($taskType === 'risk_analysis') {
            $assetTypeMap = [
                'trademark' => 'TRADEMARK_RISK_ANALYSIS',
                'patent' => 'PATENT_RISK_ANALYSIS',
                'ssl' => 'SSL_RISK_ANALYSIS',
            ];
            return $assetTypeMap[$assetType] ?? 'RISK_ANALYSIS_GENERIC';
        }
        
        if ($taskType === 'report') {
            return 'DAILY_REPORT_GENERATE';
        }
        
        return 'GENERIC';
    }
    
    /**
     * 发送 HTTP POST 请求
     */
    protected function httpPost(string $path, array $data): array
    {
        $url = $this->baseUrl . $path;
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->config['api_key']
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("HTTP 请求失败：{$error}");
        }
        
        if ($httpCode !== 200) {
            $errorData = json_decode($response, true);
            throw new Exception("API 返回错误 ({$httpCode}): " . ($errorData['message'] ?? $response));
        }
        
        return json_decode($response, true);
    }
    
    /**
     * 解析响应
     */
    protected function parseResponse(array $response, string $taskType, string $model): array
    {
        // 阿里云百炼响应格式
        if (!isset($response['output']['choices'][0]['message']['content'])) {
            throw new Exception("响应格式异常");
        }
        
        $content = $response['output']['choices'][0]['message']['content'];
        $usage = $response['usage'] ?? [];
        
        // 尝试解析 JSON 响应
        $parsedContent = json_decode($content, true);
        if ($parsedContent === null) {
            $parsedContent = ['content' => $content];
        }
        
        // 计算成本（按阿里云定价）
        $tokenUsed = $usage['total_tokens'] ?? 0;
        $cost = $this->calculateCost($model, $tokenUsed);
        
        return array_merge($parsedContent, [
            'model' => $model,
            'token_used' => $tokenUsed,
            'cost' => $cost,
            'raw_content' => $content,
        ]);
    }
    
    /**
     * 计算成本
     */
    protected function calculateCost(string $model, int $tokens): float
    {
        // 阿里云百炼定价（元/1000 tokens）
        $priceMap = [
            'qwen-turbo' => 0.008,
            'qwen-plus' => 0.02,
            'qwen-max' => 0.04,
        ];
        
        $price = $priceMap[$model] ?? 0.008;
        return round(($tokens / 1000) * $price, 4);
    }
}
