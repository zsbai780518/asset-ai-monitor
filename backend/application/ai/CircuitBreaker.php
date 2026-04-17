<?php
// +----------------------------------------------------------------------
// | 熔断器 - 保护 AI 服务免受过载影响
// +----------------------------------------------------------------------
// | 实现：半开/关闭/打开三态熔断
// +----------------------------------------------------------------------

namespace app\ai;

use think\facade\Log;
use Exception;

class CircuitBreaker
{
    /**
     * 熔断状态
     */
    const STATE_CLOSED = 'closed';      // 正常状态
    const STATE_OPEN = 'open';          // 熔断打开
    const STATE_HALF_OPEN = 'half_open'; // 半开状态（试探）
    
    /**
     * 配置
     */
    protected $config = [
        'failure_threshold' => 5,      // 失败次数阈值
        'success_threshold' => 2,       // 成功次数阈值（半开转关闭）
        'timeout' => 60,                // 熔断超时（秒）
    ];
    
    /**
     * 熔断状态存储
     */
    protected $states = [];
    
    /**
     * 构造函数
     */
    public function __construct(array $config = [])
    {
        $this->config = array_merge($this->config, $config);
    }
    
    /**
     * 检查熔断是否打开
     */
    public function isOpen(string $provider): bool
    {
        $state = $this->getState($provider);
        
        if ($state['status'] === self::STATE_OPEN) {
            // 检查是否超时，超时则转为半开
            if (time() - $state['last_failure_time'] >= $this->config['timeout']) {
                $this->setState($provider, self::STATE_HALF_OPEN, $state['failure_count'], 0);
                Log::info("熔断器转为半开状态", ['provider' => $provider]);
                return false;
            }
            return true;
        }
        
        return false;
    }
    
    /**
     * 记录成功
     */
    public function recordSuccess(string $provider): void
    {
        $state = $this->getState($provider);
        
        if ($state['status'] === self::STATE_HALF_OPEN) {
            $successCount = $state['success_count'] + 1;
            if ($successCount >= $this->config['success_threshold']) {
                // 半开转关闭
                $this->setState($provider, self::STATE_CLOSED, 0, 0);
                Log::info("熔断器转为关闭状态", ['provider' => $provider]);
            } else {
                $this->setState($provider, self::STATE_HALF_OPEN, $state['failure_count'], $successCount);
            }
        } else {
            // 关闭状态下重置失败计数
            $this->setState($provider, self::STATE_CLOSED, 0, 0);
        }
    }
    
    /**
     * 记录失败
     */
    public function recordFailure(string $provider, Exception $exception): void
    {
        $state = $this->getState($provider);
        $failureCount = $state['failure_count'] + 1;
        
        Log::warning("AI 服务调用失败", [
            'provider' => $provider,
            'failure_count' => $failureCount,
            'error' => $exception->getMessage(),
        ]);
        
        if ($state['status'] === self::STATE_HALF_OPEN) {
            // 半开状态下失败，立即打开
            $this->setState($provider, self::STATE_OPEN, $failureCount, 0);
            Log::warning("熔断器打开（半开失败）", ['provider' => $provider]);
        } elseif ($failureCount >= $this->config['failure_threshold']) {
            // 达到阈值，打开熔断
            $this->setState($provider, self::STATE_OPEN, $failureCount, 0);
            Log::warning("熔断器打开", ['provider' => $provider]);
        } else {
            $this->setState($provider, $state['status'], $failureCount, 0);
        }
    }
    
    /**
     * 获取状态
     */
    protected function getState(string $provider): array
    {
        return $this->states[$provider] ?? [
            'status' => self::STATE_CLOSED,
            'failure_count' => 0,
            'success_count' => 0,
            'last_failure_time' => 0,
        ];
    }
    
    /**
     * 设置状态
     */
    protected function setState(string $provider, string $status, int $failureCount, int $successCount): void
    {
        $this->states[$provider] = [
            'status' => $status,
            'failure_count' => $failureCount,
            'success_count' => $successCount,
            'last_failure_time' => $status === self::STATE_OPEN ? time() : 0,
        ];
    }
    
    /**
     * 手动重置熔断器
     */
    public function reset(string $provider): void
    {
        $this->setState($provider, self::STATE_CLOSED, 0, 0);
        Log::info("熔断器手动重置", ['provider' => $provider]);
    }
    
    /**
     * 获取所有状态
     */
    public function getAllStates(): array
    {
        return $this->states;
    }
}
