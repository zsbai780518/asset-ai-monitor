<?php
// +----------------------------------------------------------------------
// | 企业数字资产监控系统 - AI 模块数据库迁移脚本
// +----------------------------------------------------------------------
// | 创建时间：2026-04-18
// | 功能：创建 AI 分析、报告、服务商配置等数据表
// +----------------------------------------------------------------------

use think\migration\Migrator;
use think\migration\db\Column;

class AddAiModule extends Migrator
{
    /**
     * Change Method
     */
    public function change()
    {
        // 1. AI 服务商配置表
        $this->createAiProviderConfig();
        
        // 2. AI 分析结果表
        $this->createAiAnalysisResult();
        
        // 3. AI 报告存档表
        $this->createAiReport();
        
        // 4. AI Prompt 模板表
        $this->createAiPromptTemplate();
        
        // 5. 自动化处置规则表
        $this->createAiAutoActionRule();
    }
    
    /**
     * 创建 AI 服务商配置表
     */
    private function createAiProviderConfig()
    {
        $table = $this->table('ai_provider_config', [
            'engine' => 'InnoDB',
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'AI 服务商配置表'
        ]);
        
        $table
            ->addColumn('provider_code', 'string', ['limit' => 50, 'null' => false, 'comment' => '服务商代码'])
            ->addColumn('provider_name', 'string', ['limit' => 100, 'null' => false, 'comment' => '服务商名称'])
            ->addColumn('api_key', 'string', ['limit' => 500, 'null' => false, 'comment' => 'API 密钥 (加密存储)'])
            ->addColumn('api_secret', 'string', ['limit' => 500, 'null' => true, 'comment' => 'API 密钥 (加密存储)'])
            ->addColumn('base_url', 'string', ['limit' => 500, 'null' => false, 'comment' => 'API 基础 URL'])
            ->addColumn('enabled', 'boolean', ['default' => true, 'comment' => '是否启用'])
            ->addColumn('weight', 'integer', ['limit' => 3, 'default' => 0, 'comment' => '流量权重'])
            ->addColumn('daily_limit', 'integer', ['limit' => 11, 'default' => 0, 'comment' => '日调用限额'])
            ->addColumn('monthly_budget', 'decimal', ['precision' => 10, 'scale' => 2, 'default' => 0, 'comment' => '月度预算'])
            ->addColumn('current_cost', 'decimal', ['precision' => 10, 'scale' => 2, 'default' => 0, 'comment' => '当前消耗'])
            ->addColumn('today_calls', 'integer', ['limit' => 11, 'default' => 0, 'comment' => '今日调用次数'])
            ->addColumn('circuit_breaker', 'boolean', ['default' => false, 'comment' => '熔断状态'])
            ->addColumn('last_error', 'text', ['null' => true, 'comment' => '最近错误信息'])
            ->addColumn('last_error_time', 'datetime', ['null' => true, 'comment' => '最近错误时间'])
            ->addColumn('created_at', 'datetime', ['null' => false])
            ->addColumn('updated_at', 'datetime', ['null' => false])
            ->addIndex(['provider_code'], ['unique' => true, 'name' => 'uk_provider_code'])
            ->create();
        
        // 插入默认服务商配置
        $this->execute("INSERT INTO ai_provider_config (provider_code, provider_name, api_key, api_secret, base_url, enabled, weight, created_at, updated_at) VALUES 
            ('aliyun', '阿里云百炼', '', '', 'https://dashscope.aliyuncs.com/api/v1', 1, 60, NOW(), NOW()),
            ('baidu', '百度文心一言', '', '', 'https://aip.baidubce.com/rpc/2.0/ai_custom/v1', 0, 30, NOW(), NOW()),
            ('tencent', '腾讯混元', '', '', 'https://api.lke.tencent.cloud/v1', 0, 10, NOW(), NOW())
        ");
    }
    
    /**
     * 创建 AI 分析结果表
     */
    private function createAiAnalysisResult()
    {
        $table = $this->table('ai_analysis_result', [
            'engine' => 'InnoDB',
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'AI 分析结果表'
        ]);
        
        $table
            ->addColumn('asset_id', 'integer', ['limit' => 20, 'null' => false, 'comment' => '资产 ID'])
            ->addColumn('asset_type', 'string', ['limit' => 50, 'null' => false, 'comment' => '资产类型：trademark/patent/copyright/domain/ssl/website/server'])
            ->addColumn('analysis_type', 'string', ['limit' => 50, 'null' => false, 'comment' => '分析类型：risk/predict/report'])
            ->addColumn('risk_score', 'integer', ['limit' => 3, 'null' => true, 'comment' => '风险评分 0-100'])
            ->addColumn('risk_level', 'string', ['limit' => 20, 'null' => true, 'comment' => '风险等级：safe/low/medium/high/critical'])
            ->addColumn('ai_suggestion', 'text', ['null' => true, 'comment' => 'AI 处置建议'])
            ->addColumn('raw_response', 'text', ['null' => true, 'comment' => 'AI 原始响应'])
            ->addColumn('provider', 'string', ['limit' => 50, 'null' => true, 'comment' => 'AI 服务商'])
            ->addColumn('model', 'string', ['limit' => 100, 'null' => true, 'comment' => '使用模型'])
            ->addColumn('token_used', 'integer', ['limit' => 11, 'null' => true, 'comment' => '消耗 Token 数'])
            ->addColumn('cost', 'decimal', ['precision' => 10, 'scale' => 4, 'null' => true, 'comment' => 'API 成本 (元)'])
            ->addColumn('input_data', 'text', ['null' => true, 'comment' => '输入数据 (JSON)'])
            ->addColumn('created_at', 'datetime', ['null' => false])
            ->addColumn('expires_at', 'datetime', ['null' => true, 'comment' => '结果有效期'])
            ->addIndex(['asset_id'], ['name' => 'idx_asset_id'])
            ->addIndex(['asset_type'], ['name' => 'idx_asset_type'])
            ->addIndex(['analysis_type'], ['name' => 'idx_analysis_type'])
            ->addIndex(['created_at'], ['name' => 'idx_created_at'])
            ->addIndex(['risk_level'], ['name' => 'idx_risk_level'])
            ->create();
    }
    
    /**
     * 创建 AI 报告存档表
     */
    private function createAiReport()
    {
        $table = $this->table('ai_report', [
            'engine' => 'InnoDB',
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'AI 报告存档表'
        ]);
        
        $table
            ->addColumn('report_type', 'string', ['limit' => 50, 'null' => false, 'comment' => '报告类型：daily/weekly/monthly/special'])
            ->addColumn('report_date', 'date', ['null' => false, 'comment' => '报告日期'])
            ->addColumn('title', 'string', ['limit' => 200, 'null' => false, 'comment' => '报告标题'])
            ->addColumn('content_md', 'text', ['null' => true, 'comment' => 'Markdown 内容'])
            ->addColumn('content_html', 'text', ['null' => true, 'comment' => 'HTML 内容'])
            ->addColumn('pdf_path', 'string', ['limit' => 500, 'null' => true, 'comment' => 'PDF 文件路径'])
            ->addColumn('recipients', 'text', ['null' => true, 'comment' => '接收人列表 (JSON)'])
            ->addColumn('send_status', 'boolean', ['default' => false, 'comment' => '发送状态 0 未发 1 已发'])
            ->addColumn('send_time', 'datetime', ['null' => true, 'comment' => '发送时间'])
            ->addColumn('send_channel', 'string', ['limit' => 50, 'null' => true, 'comment' => '发送渠道：email/wechat/dingtalk'])
            ->addColumn('created_at', 'datetime', ['null' => false])
            ->addIndex(['report_type', 'report_date'], ['unique' => true, 'name' => 'uk_type_date'])
            ->addIndex(['report_date'], ['name' => 'idx_report_date'])
            ->create();
    }
    
    /**
     * 创建 AI Prompt 模板表
     */
    private function createAiPromptTemplate()
    {
        $table = $this->table('ai_prompt_template', [
            'engine' => 'InnoDB',
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => 'AI Prompt 模板表'
        ]);
        
        $table
            ->addColumn('template_code', 'string', ['limit' => 100, 'null' => false, 'comment' => '模板代码'])
            ->addColumn('template_name', 'string', ['limit' => 200, 'null' => false, 'comment' => '模板名称'])
            ->addColumn('task_type', 'string', ['limit' => 50, 'null' => false, 'comment' => '任务类型：risk_analysis/predict/report/auto_action'])
            ->addColumn('asset_type', 'string', ['limit' => 50, 'null' => true, 'comment' => '适用资产类型'])
            ->addColumn('prompt_template', 'text', ['null' => false, 'comment' => 'Prompt 模板内容'])
            ->addColumn('variables', 'text', ['null' => true, 'comment' => '变量定义 (JSON)'])
            ->addColumn('temperature', 'decimal', ['precision' => 3, 'scale' => 2, 'default' => 0.7, 'comment' => '温度参数'])
            ->addColumn('max_tokens', 'integer', ['limit' => 11, 'default' => 2048, 'comment' => '最大 Token 数'])
            ->addColumn('enabled', 'boolean', ['default' => true, 'comment' => '是否启用'])
            ->addColumn('version', 'string', ['limit' => 20, 'default' => '1.0.0', 'comment' => '版本号'])
            ->addColumn('created_at', 'datetime', ['null' => false])
            ->addColumn('updated_at', 'datetime', ['null' => false])
            ->addIndex(['template_code'], ['unique' => true, 'name' => 'uk_template_code'])
            ->addIndex(['task_type'], ['name' => 'idx_task_type'])
            ->create();
        
        // 插入默认 Prompt 模板
        $this->insertDefaultPromptTemplates();
    }
    
    /**
     * 创建自动化处置规则表
     */
    private function createAiAutoActionRule()
    {
        $table = $this->table('ai_auto_action_rule', [
            'engine' => 'InnoDB',
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => '自动化处置规则表'
        ]);
        
        $table
            ->addColumn('rule_name', 'string', ['limit' => 200, 'null' => false, 'comment' => '规则名称'])
            ->addColumn('asset_type', 'string', ['limit' => 50, 'null' => true, 'comment' => '适用资产类型'])
            ->addColumn('trigger_condition', 'text', ['null' => false, 'comment' => '触发条件 (JSON)'])
            ->addColumn('actions', 'text', ['null' => false, 'comment' => '执行动作 (JSON)'])
            ->addColumn('priority', 'integer', ['limit' => 3, 'default' => 100, 'comment' => '优先级 (数字越小优先级越高)'])
            ->addColumn('enabled', 'boolean', ['default' => true, 'comment' => '是否启用'])
            ->addColumn('executed_count', 'integer', ['limit' => 11, 'default' => 0, 'comment' => '执行次数'])
            ->addColumn('last_executed_at', 'datetime', ['null' => true, 'comment' => '最后执行时间'])
            ->addColumn('created_at', 'datetime', ['null' => false])
            ->addColumn('updated_at', 'datetime', ['null' => false])
            ->addIndex(['asset_type'], ['name' => 'idx_asset_type'])
            ->addIndex(['enabled'], ['name' => 'idx_enabled'])
            ->create();
        
        // 插入默认规则
        $this->insertDefaultAutoActionRules();
    }
    
    /**
     * 插入默认 Prompt 模板
     */
    private function insertDefaultPromptTemplates()
    {
        $templates = [
            // 商标风险分析
            [
                'template_code' => 'TRADEMARK_RISK_ANALYSIS',
                'template_name' => '商标风险分析',
                'task_type' => 'risk_analysis',
                'asset_type' => 'trademark',
                'prompt_template' => '你是一位专业的知识产权风险分析专家。请分析以下商标资产的风险情况：

商标名称：{{trademark_name}}
商标注册号：{{registration_number}}
注册类别：{{class}}
有效期：{{expiry_date}}
当前状态：{{status}}

监测到的事件：
{{events}}

请完成以下分析：
1. 风险评估（0-100 分）
2. 风险等级（critical/high/medium/low/safe）
3. 主要风险点
4. 处置建议（具体可执行的步骤）
5. 紧急程度（立即/24 小时内/7 天内/定期关注）

请以 JSON 格式输出：
{
    "risk_score": 0-100,
    "risk_level": "critical|high|medium|low|safe",
    "risk_points": ["风险点 1", "风险点 2"],
    "suggestions": ["建议 1", "建议 2"],
    "urgency": "immediate|24h|7d|monitor",
    "reasoning": "分析推理过程"
}',
                'variables' => '{"trademark_name":"商标名称","registration_number":"注册号","class":"类别","expiry_date":"有效期","status":"状态","events":"监测事件"}',
                'temperature' => 0.3,
                'max_tokens' => 1024
            ],
            // 专利风险分析
            [
                'template_code' => 'PATENT_RISK_ANALYSIS',
                'template_name' => '专利风险分析',
                'task_type' => 'risk_analysis',
                'asset_type' => 'patent',
                'prompt_template' => '你是一位专业的专利风险分析专家。请分析以下专利资产的风险情况：

专利名称：{{patent_name}}
专利号：{{patent_number}}
专利类型：{{patent_type}}
申请日期：{{application_date}}
授权日期：{{grant_date}}
年费缴纳状态：{{fee_status}}
法律状态：{{legal_status}}

监测到的事件：
{{events}}

请完成以下分析：
1. 风险评估（0-100 分）
2. 风险等级
3. 主要风险点（年费逾期、无效宣告、侵权风险等）
4. 处置建议
5. 紧急程度

请以 JSON 格式输出分析结果。',
                'variables' => '{"patent_name":"专利名称","patent_number":"专利号","patent_type":"类型","application_date":"申请日","grant_date":"授权日","fee_status":"年费状态","legal_status":"法律状态","events":"监测事件"}',
                'temperature' => 0.3,
                'max_tokens' => 1024
            ],
            // SSL 证书风险分析
            [
                'template_code' => 'SSL_RISK_ANALYSIS',
                'template_name' => 'SSL 证书风险分析',
                'task_type' => 'risk_analysis',
                'asset_type' => 'ssl',
                'prompt_template' => '你是一位专业的网络安全专家。请分析以下 SSL 证书的风险情况：

域名：{{domain}}
证书颁发机构：{{issuer}}
有效期：{{valid_from}} 至 {{valid_to}}
剩余天数：{{days_remaining}}
加密算法：{{algorithm}}
证书链状态：{{chain_status}}

监测到的问题：
{{issues}}

请完成以下分析：
1. 风险评估（0-100 分）
2. 风险等级
3. 主要风险点
4. 处置建议（包含具体操作步骤）
5. 紧急程度

请以 JSON 格式输出。',
                'variables' => '{"domain":"域名","issuer":"颁发机构","valid_from":"生效时间","valid_to":"到期时间","days_remaining":"剩余天数","algorithm":"加密算法","chain_status":"证书链状态","issues":"监测问题"}',
                'temperature' => 0.3,
                'max_tokens' => 1024
            ],
            // 日报生成
            [
                'template_code' => 'DAILY_REPORT_GENERATE',
                'template_name' => 'AI 监控日报生成',
                'task_type' => 'report',
                'asset_type' => null,
                'prompt_template' => '你是一位专业的企业数字资产监控报告生成专家。请根据以下数据生成一份 AI 监控日报：

【基础数据】
报告日期：{{report_date}}
监控资产总数：{{total_assets}}
今日新增预警：{{new_alerts}} 条
待处理工单：{{pending_tickets}} 个

【预警分布】
紧急：{{critical_count}} 条
高危：{{high_count}} 条
中危：{{medium_count}} 条
低危：{{low_count}} 条

【今日风险事件】
{{risk_events}}

【处置情况】
{{处置情况}}

请生成一份专业的监控日报，包含：
1. 核心指标概览（用简洁的语言总结）
2. 紧急风险详情（需要立即处理的事项）
3. 风险趋势分析（与昨日/上周对比）
4. 今日处置建议（按优先级排序）

要求：
- 语言专业、简洁、易懂
- 重点突出，层次分明
- 建议具体可执行
- 适当使用 emoji 增强可读性',
                'variables' => '{"report_date":"报告日期","total_assets":"资产总数","new_alerts":"新增预警","pending_tickets":"待办工单","critical_count":"紧急数量","high_count":"高危数量","medium_count":"中危数量","low_count":"低危数量","risk_events":"风险事件","处置情况":"处置情况"}',
                'temperature' => 0.7,
                'max_tokens' => 2048
            ]
        ];
        
        foreach ($templates as $template) {
            $this->execute(sprintf(
                "INSERT INTO ai_prompt_template (template_code, template_name, task_type, asset_type, prompt_template, variables, temperature, max_tokens, created_at, updated_at) 
                VALUES ('%s', '%s', '%s', %s, '%s', '%s', %s, %d, NOW(), NOW())",
                $template['template_code'],
                $template['template_name'],
                $template['task_type'],
                $template['asset_type'] ? "'{$template['asset_type']}'" : 'NULL',
                addslashes($template['prompt_template']),
                addslashes($template['variables']),
                $template['temperature'],
                $template['max_tokens']
            ));
        }
    }
    
    /**
     * 插入默认自动化处置规则
     */
    private function insertDefaultAutoActionRules()
    {
        $rules = [
            // SSL 证书到期自动续费
            [
                'rule_name' => 'SSL 证书到期自动续费',
                'asset_type' => 'ssl',
                'trigger_condition' => '{"risk_level":"critical","risk_score_min":90,"event_type":"ssl_expiring","days_remaining_max":30}',
                'actions' => '[{"type":"create_ticket","priority":"high"},{"type":"send_notification","channels":["email","wechat"]}]',
                'priority' => 10
            ],
            // 商标撤三自动创建工单
            [
                'rule_name' => '商标撤三申请自动响应',
                'asset_type' => 'trademark',
                'trigger_condition' => '{"risk_level":"critical","event_type":"trademark_revocation_three"}',
                'actions' => '[{"type":"create_ticket","priority":"critical"},{"type":"send_notification","channels":["email","wechat","sms"]}]',
                'priority' => 5
            ],
            // 域名到期预警
            [
                'rule_name' => '域名到期预警',
                'asset_type' => 'domain',
                'trigger_condition' => '{"risk_level":"high","risk_score_min":70,"event_type":"domain_expiring","days_remaining_max":60}',
                'actions' => '[{"type":"create_ticket","priority":"high"},{"type":"send_notification","channels":["email","wechat"]}]',
                'priority' => 15
            ],
            // 网站异常自动告警
            [
                'rule_name' => '网站异常自动告警',
                'asset_type' => 'website',
                'trigger_condition' => '{"risk_level":"high","event_type":"website_down"}',
                'actions' => '[{"type":"create_ticket","priority":"high"},{"type":"send_notification","channels":["wechat","sms"]}]',
                'priority' => 8
            ]
        ];
        
        foreach ($rules as $rule) {
            $this->execute(sprintf(
                "INSERT INTO ai_auto_action_rule (rule_name, asset_type, trigger_condition, actions, priority, created_at, updated_at) 
                VALUES ('%s', '%s', '%s', '%s', %d, NOW(), NOW())",
                $rule['rule_name'],
                $rule['asset_type'],
                addslashes($rule['trigger_condition']),
                addslashes($rule['actions']),
                $rule['priority']
            ));
        }
    }
}
