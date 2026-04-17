<?php
// +----------------------------------------------------------------------
// | AI 服务商接口定义
// +----------------------------------------------------------------------

namespace app\ai\Provider;

interface ProviderInterface
{
    /**
     * 获取服务商名称
     * 
     * @return string
     */
    public function getName(): string;
    
    /**
     * 调用 AI 服务
     * 
     * @param string $taskType 任务类型：risk_analysis/predict/report/auto_action
     * @param array $input 输入数据
     * @param array $options 可选配置
     * @return array 分析结果
     */
    public function call(string $taskType, array $input, array $options = []): array;
    
    /**
     * 获取服务商配置
     * 
     * @return array
     */
    public function getConfig(): array;
}
