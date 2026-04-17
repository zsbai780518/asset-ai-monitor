<?php
// +----------------------------------------------------------------------
// | AI 服务配置
// +----------------------------------------------------------------------

return [
    // AI 服务商配置
    'providers' => [
        'aliyun' => [
            'enabled' => true,
            'base_url' => 'https://dashscope.aliyuncs.com/api/v1',
            'api_key' => '',  // 从环境变量或数据库读取
            'weight' => 60,
        ],
        'baidu' => [
            'enabled' => false,
            'base_url' => 'https://aip.baidubce.com/rpc/2.0/ai_custom/v1',
            'api_key' => '',
            'api_secret' => '',
            'weight' => 30,
        ],
        'tencent' => [
            'enabled' => false,
            'base_url' => 'https://api.lke.tencent.cloud/v1',
            'api_key' => '',
            'api_secret' => '',
            'weight' => 10,
        ],
    ],
    
    // 熔断器配置
    'circuit_breaker' => [
        'failure_threshold' => 5,
        'success_threshold' => 2,
        'timeout' => 60,
    ],
    
    // 缓存配置
    'cache' => [
        'enabled' => true,
        'default_ttl' => 3600,  // 1 小时
    ],
    
    // 日志配置
    'log' => [
        'enabled' => true,
        'level' => 'info',
    ],
];
