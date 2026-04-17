<?php
// +----------------------------------------------------------------------
// | 百度文心一言 AI 服务商实现
// +----------------------------------------------------------------------
// | 文档：https://cloud.baidu.com/doc/WENXINWORKSHOP/
// +----------------------------------------------------------------------

namespace app\ai\Provider;

use Exception;

class BaiduProvider implements ProviderInterface
{
    /**
     * 服务商配置
     */
    protected $config;
    
    /**
     * API 基础 URL
     */
    protected $baseUrl = 'https://aip.baidubce.com/rpc/2.0/ai_custom/v1';
    
    /**
     * Access Token 缓存
     */
    protected $accessToken;
    
    /**
     * Token 过期时间
     */
    protected $tokenExpiresAt;
    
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
        return '百度文心一言';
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
        // 1. 获取 Access Token
        $accessToken = $this->getAccessToken();
        
        // 2. 获取 Prompt
        $prompt = $this->buildPrompt($taskType, $input);
        
        // 3. 选择模型
        $model = $this->selectModel($taskType, $options);
        
        // 4. 构建请求
        $requestBody = [
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            'temperature' => $options['temperature'] ?? 0.7,
            'max_output_tokens' => $options['max_tokens'] ?? 2048,
        ];
        
        // 5. 发送请求
        $endpoint = "/wenxinworkshop/chat/{$model}";
        $response = $this->httpPost($endpoint, $requestBody, $accessToken);
        
        // 6. 解析响应
        return $this->parseResponse($response, $taskType, $model);
    }
    
    /**
     * 获取 Access Token
     */
    protected function getAccessToken(): string
    {
        // 检查缓存
        if ($this->accessToken && $this->tokenExpiresAt > time()) {
            return $this->accessToken;
        }
        
        $url = 'https://aip.baidubce.com/oauth/2.0/token';
        $params = [
            'grant_type' => 'client_credentials',
            'client_id' => $this->config['api_key'],
            'client_secret' => $this->config['api_secret'],
        ];
        
        $response = $this->httpGet($url, $params);
        
        if (!isset($response['access_token'])) {
            throw new Exception("获取百度 Access Token 失败");
        }
        
        $this->accessToken = $response['access_token'];
        $this->tokenExpiresAt = time() + ($response['expires_in'] ?? 2592000) - 3600; // 提前 1 小时刷新
        
        return $this->accessToken;
    }
    
    /**
     * 构建 Prompt
     */
    protected function buildPrompt(string $taskType, array $input): string
    {
        // 简化实现，参考 AliyunProvider
        switch ($taskType) {
            case 'risk_analysis':
                return $this->buildRiskAnalysisPrompt($input);
            case 'report':
                return $this->buildReportPrompt($input);
            case 'predict':
                return $this->buildPredictPrompt($input);
            default:
                return json_encode($input, JSON_UNESCAPED_UNICODE);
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
        
        return "你是一位专业的风险分析专家。请分析以下{$assetType}资产的风险情况：

资产信息：" . json_encode($assetData, JSON_UNESCAPED_UNICODE) . "

监测事件：
{$eventsText}

请以 JSON 格式输出风险评估结果，包含 risk_score(0-100)、risk_level(critical/high/medium/low/safe)、risk_points、suggestions、urgency。";
    }
    
    /**
     * 构建报告 Prompt
     */
    protected function buildReportPrompt(array $input): string
    {
        $data = $input['data'] ?? [];
        return "请根据以下数据生成监控报告：" . json_encode($data, JSON_UNESCAPED_UNICODE);
    }
    
    /**
     * 构建预测 Prompt
     */
    protected function buildPredictPrompt(array $input): string
    {
        return "请根据历史数据预测趋势：" . json_encode($input, JSON_UNESCAPED_UNICODE);
    }
    
    /**
     * 选择模型
     */
    protected function selectModel(string $taskType, array $options = []): string
    {
        $modelMap = [
            'risk_analysis' => 'ernie-bot',
            'report' => 'ernie-bot-turbo',
            'predict' => 'ernie-bot',
        ];
        
        return $options['model'] ?? ($modelMap[$taskType] ?? 'ernie-bot-turbo');
    }
    
    /**
     * 发送 HTTP POST 请求
     */
    protected function httpPost(string $path, array $data, string $accessToken): array
    {
        $url = $this->baseUrl . $path . '?access_token=' . $accessToken;
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new Exception("百度 API 返回错误 ({$httpCode})");
        }
        
        return json_decode($response, true);
    }
    
    /**
     * 发送 HTTP GET 请求
     */
    protected function httpGet(string $url, array $params): array
    {
        $fullUrl = $url . '?' . http_build_query($params);
        
        $ch = curl_init($fullUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($response, true);
    }
    
    /**
     * 解析响应
     */
    protected function parseResponse(array $response, string $taskType, string $model): array
    {
        if (!isset($response['result'])) {
            throw new Exception("百度响应格式异常");
        }
        
        $content = $response['result'];
        $usage = $response['usage'] ?? [];
        
        $parsedContent = json_decode($content, true);
        if ($parsedContent === null) {
            $parsedContent = ['content' => $content];
        }
        
        $tokenUsed = ($usage['total_tokens'] ?? 0);
        $cost = $this->calculateCost($model, $tokenUsed);
        
        return array_merge($parsedContent, [
            'model' => $model,
            'token_used' => $tokenUsed,
            'cost' => $cost,
        ]);
    }
    
    /**
     * 计算成本
     */
    protected function calculateCost(string $model, int $tokens): float
    {
        $priceMap = [
            'ernie-bot' => 0.012,
            'ernie-bot-turbo' => 0.008,
        ];
        
        $price = $priceMap[$model] ?? 0.008;
        return round(($tokens / 1000) * $price, 4);
    }
}
