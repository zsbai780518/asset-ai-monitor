<?php
// +----------------------------------------------------------------------
// | 路由策略 - 智能选择 AI 服务商
// +----------------------------------------------------------------------

namespace app\ai\Strategy;

use think\facade\Log;

class RouteStrategy
{
    /**
     * 配置
     */
    protected $config = [
        'default' => 'aliyun',
        'task_provider_map' => [
            'risk_analysis' => ['aliyun', 'baidu', 'tencent'],
            'report' => ['aliyun', 'baidu'],
            'predict' => ['aliyun', 'baidu'],
        ],
    ];
    
    /**
     * 选择服务商
     * 
     * @param string $taskType 任务类型
     * @param array $input 输入数据
     * @param array $providers 可用服务商实例
     * @return string 选中的服务商代码
     */
    public function select(string $taskType, array $input, array $providers): string
    {
        // 1. 获取该任务类型的候选服务商列表
        $candidates = $this->config['task_provider_map'][$taskType] ?? [$this->config['default']];
        
        // 2. 过滤出可用的服务商
        $available = [];
        foreach ($candidates as $code) {
            if (isset($providers[$code])) {
                $available[] = $code;
            }
        }
        
        if (empty($available)) {
            // 没有候选，返回第一个可用的
            foreach ($providers as $code => $provider) {
                return $code;
            }
            throw new \Exception("没有可用的 AI 服务商");
        }
        
        // 3. 如果有多个候选，根据权重选择
        if (count($available) > 1) {
            return $this->selectByWeight($available, $providers);
        }
        
        return $available[0];
    }
    
    /**
     * 按权重选择
     */
    protected function selectByWeight(array $candidates, array $providers): string
    {
        // TODO: 从数据库读取权重配置
        // 这里简化实现：返回第一个
        return $candidates[0];
    }
    
    /**
     * 根据成本选择最便宜的服务商
     */
    public function selectByCost(array $providers): string
    {
        // TODO: 实现成本优先策略
        return array_key_first($providers);
    }
    
    /**
     * 根据延迟选择最快的服务商
     */
    public function selectByLatency(array $providers): string
    {
        // TODO: 实现延迟优先策略（需要历史延迟数据）
        return array_key_first($providers);
    }
}
