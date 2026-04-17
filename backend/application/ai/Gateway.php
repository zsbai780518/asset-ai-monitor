<?php
// +----------------------------------------------------------------------
// | AI Gateway - 统一 AI 服务网关入口
// +----------------------------------------------------------------------
// | 功能：统一调度多家 AI 服务商，支持智能路由、限流熔断、结果缓存
// +----------------------------------------------------------------------

namespace app\ai;

use app\ai\Provider\ProviderInterface;
use app\ai\Provider\AliyunProvider;
use app\ai\Provider\BaiduProvider;
use app\ai\Provider\TencentProvider;
use think\facade\Cache;
use think\facade\Log;
use Exception;

class Gateway
{
    /**
     * AI 服务商实例映射
     */
    protected $providers = [];
    
    /**
     * 服务商配置
     */
    protected $config = [];
    
    /**
     * 熔断器实例
     */
    protected $circuitBreaker;
    
    /**
     * 路由策略实例
     */
    protected $routeStrategy;
    
    /**
     * 构造函数
     */
    public function __construct()
    {
        $this->config = config('ai.providers', []);
        $this->circuitBreaker = new CircuitBreaker();
        $this->routeStrategy = new Strategy\RouteStrategy();
        $this->initProviders();
    }
    
    /**
     * 初始化服务商实例
     */
    protected function initProviders()
    {
        $providerMap = [
            'aliyun' => AliyunProvider::class,
            'baidu' => BaiduProvider::class,
            'tencent' => TencentProvider::class,
        ];
        
        foreach ($this->config as $providerCode => $providerConfig) {
            if (isset($providerMap[$providerCode]) && $providerConfig['enabled']) {
                $this->providers[$providerCode] = new $providerMap[$providerCode]($providerConfig);
            }
        }
    }
    
    /**
     * 执行 AI 分析任务
     * 
     * @param string $taskType 任务类型：risk_analysis/predict/report/auto_action
     * @param array $input 输入数据
     * @param array $options 可选配置
     * @return array 分析结果
     */
    public function analyze(string $taskType, array $input, array $options = []): array
    {
        // 1. 选择服务商（智能路由）
        $providerCode = $this->routeStrategy->select($taskType, $input, $this->providers);
        
        if (!isset($this->providers[$providerCode])) {
            throw new Exception("无可用的 AI 服务商");
        }
        
        // 2. 检查熔断状态
        if ($this->circuitBreaker->isOpen($providerCode)) {
            Log::warning("AI 服务商 [{$providerCode}] 熔断中，尝试降级");
            // 尝试切换到备用服务商
            $providerCode = $this->fallbackProvider($providerCode);
            if (!$providerCode) {
                throw new Exception("所有 AI 服务商均不可用");
            }
        }
        
        // 3. 检查限流
        if (!$this->checkRateLimit($providerCode)) {
            throw new Exception("AI 服务商 [{$providerCode}] 已达调用限额");
        }
        
        // 4. 检查缓存
        $cacheKey = $this->getCacheKey($taskType, $input);
        if ($options['use_cache'] ?? true) {
            $cachedResult = Cache::get($cacheKey);
            if ($cachedResult) {
                Log::info("AI 分析命中缓存", ['task_type' => $taskType, 'provider' => $providerCode]);
                return $cachedResult;
            }
        }
        
        // 5. 调用 AI 服务
        $startTime = microtime(true);
        try {
            $provider = $this->providers[$providerCode];
            $result = $provider->call($taskType, $input, $options);
            
            // 记录成功
            $this->circuitBreaker->recordSuccess($providerCode);
            $this->recordUsage($providerCode, $result);
            
            // 计算耗时
            $duration = round((microtime(true) - $startTime) * 1000, 2);
            $result['_meta'] = [
                'provider' => $providerCode,
                'model' => $result['model'] ?? 'unknown',
                'duration_ms' => $duration,
                'token_used' => $result['token_used'] ?? 0,
                'cost' => $result['cost'] ?? 0,
            ];
            
            // 缓存结果
            if ($options['use_cache'] ?? true) {
                $cacheTtl = $options['cache_ttl'] ?? 3600; // 默认缓存 1 小时
                Cache::set($cacheKey, $result, $cacheTtl);
            }
            
            Log::info("AI 分析成功", [
                'task_type' => $taskType,
                'provider' => $providerCode,
                'duration_ms' => $duration,
                'token_used' => $result['token_used'] ?? 0,
            ]);
            
            return $result;
            
        } catch (Exception $e) {
            // 记录失败
            $this->circuitBreaker->recordFailure($providerCode, $e);
            
            Log::error("AI 分析失败", [
                'task_type' => $taskType,
                'provider' => $providerCode,
                'error' => $e->getMessage(),
            ]);
            
            // 尝试降级
            if ($options['auto_retry'] ?? true) {
                return $this->retryWithFallback($taskType, $input, $options, $providerCode);
            }
            
            throw $e;
        }
    }
    
    /**
     * 生成 AI 报告
     * 
     * @param string $reportType 报告类型：daily/weekly/monthly/special
     * @param array $data 报告数据
     * @return array 生成的报告
     */
    public function generateReport(string $reportType, array $data): array
    {
        return $this->analyze('report', [
            'report_type' => $reportType,
            'data' => $data,
        ]);
    }
    
    /**
     * 风险评估
     * 
     * @param string $assetType 资产类型
     * @param array $assetData 资产数据
     * @param array $events 监测事件
     * @return array 风险评估结果
     */
    public function assessRisk(string $assetType, array $assetData, array $events = []): array
    {
        return $this->analyze('risk_analysis', [
            'asset_type' => $assetType,
            'asset_data' => $assetData,
            'events' => $events,
        ]);
    }
    
    /**
     * 预测分析
     * 
     * @param string $predictType 预测类型
     * @param array $historicalData 历史数据
     * @param int $forecastDays 预测天数
     * @return array 预测结果
     */
    public function predict(string $predictType, array $historicalData, int $forecastDays = 30): array
    {
        return $this->analyze('predict', [
            'predict_type' => $predictType,
            'historical_data' => $historicalData,
            'forecast_days' => $forecastDays,
        ]);
    }
    
    /**
     * 获取缓存键
     */
    protected function getCacheKey(string $taskType, array $input): string
    {
        $inputHash = md5(json_encode($input, JSON_UNESCAPED_UNICODE));
        return "ai:analysis:{$taskType}:{$inputHash}";
    }
    
    /**
     * 检查限流
     */
    protected function checkRateLimit(string $providerCode): bool
    {
        // TODO: 从数据库读取服务商配置，检查日限额
        return true;
    }
    
    /**
     * 记录使用情况
     */
    protected function recordUsage(string $providerCode, array $result): void
    {
        // TODO: 更新数据库中的调用次数和成本
    }
    
    /**
     * 降级切换服务商
     */
    protected function fallbackProvider(string $currentProvider): ?string
    {
        $fallbackOrder = ['aliyun', 'baidu', 'tencent'];
        $currentIndex = array_search($currentProvider, $fallbackOrder);
        
        for ($i = $currentIndex + 1; $i < count($fallbackOrder); $i++) {
            $candidate = $fallbackOrder[$i];
            if (isset($this->providers[$candidate]) && !$this->circuitBreaker->isOpen($candidate)) {
                return $candidate;
            }
        }
        
        return null;
    }
    
    /**
     * 重试（切换服务商）
     */
    protected function retryWithFallback(string $taskType, array $input, array $options, string $excludeProvider): array
    {
        $availableProviders = array_diff(array_keys($this->providers), [$excludeProvider]);
        
        foreach ($availableProviders as $providerCode) {
            if (!$this->circuitBreaker->isOpen($providerCode)) {
                try {
                    Log::info("AI 分析重试", ['task_type' => $taskType, 'new_provider' => $providerCode]);
                    return $this->analyze($taskType, $input, array_merge($options, ['auto_retry' => false]));
                } catch (Exception $e) {
                    continue;
                }
            }
        }
        
        throw new Exception("所有 AI 服务商重试失败");
    }
    
    /**
     * 获取所有可用服务商
     */
    public function getAvailableProviders(): array
    {
        $available = [];
        foreach ($this->providers as $code => $provider) {
            $available[$code] = [
                'name' => $provider->getName(),
                'enabled' => true,
                'circuit_breaker' => $this->circuitBreaker->isOpen($code),
            ];
        }
        return $available;
    }
}
