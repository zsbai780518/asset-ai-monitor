# 🤖 Asset AI Monitor

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![ThinkPHP](https://img.shields.io/badge/ThinkPHP-8.0-blue.svg)](https://www.thinkphp.cn/)
[![PHP](https://img.shields.io/badge/PHP-7.4+-purple.svg)](https://www.php.net/)

> **企业数字资产 AI 监控系统** - 基于 AI 的知识产权与线上基础设施智能监控解决方案

## ✨ 特性

- 🧠 **智能风险识别** - AI 分析商标、专利、域名、SSL 证书等资产风险
- 📊 **预测性预警** - 预测资产到期趋势、费用增长、风险概率
- 📝 **自动化报告** - 自动生成日报、周报、月报
- ⚡ **自动化处置** - 根据规则自动创建工单、发送通知
- 🔄 **多 AI 服务商** - 支持阿里云百炼、百度文心、腾讯混元，智能路由
- 🛡️ **熔断保护** - 内置熔断器，保护服务免受过载影响

## 🏗️ 技术架构

```
┌─────────────────────────────────────────────────────────┐
│                    UniAPP 前端                           │
└─────────────────────────────────────────────────────────┘
                          ↓
┌─────────────────────────────────────────────────────────┐
│         ThinkPHP 8 + AI Gateway + Multi-Provider         │
└─────────────────────────────────────────────────────────┘
                          ↓
┌─────────────────────────────────────────────────────────┐
│     Aliyun Bailian | Baidu ERNIE | Tencent HunYuan       │
└─────────────────────────────────────────────────────────┘
```

## 🚀 快速开始

### 环境要求

- PHP 7.4+
- MySQL 5.7+
- ThinkPHP 8.0+
- Composer

### 安装步骤

```bash
# 1. 克隆项目
git clone https://github.com/your-org/asset-ai-monitor.git
cd asset-ai-monitor/backend

# 2. 安装依赖
composer install

# 3. 配置数据库
cp ../config/database.example.php ../config/database.php
# 编辑 database.php 配置数据库连接

# 4. 执行数据库迁移
php think migrate:run

# 5. 配置 AI 服务商
# 登录管理后台 → AI 服务商管理 → 配置 API Key

# 6. 启动服务
php think run
```

### 测试接口

```bash
# 风险分析
curl -X POST http://localhost:8000/api/ai/analysis/risk \
  -H "Content-Type: application/json" \
  -d '{"asset_id":1,"asset_type":"trademark"}'

# 生成日报
curl -X POST http://localhost:8000/api/ai/report/daily
```

## 📁 项目结构

```
asset-ai-monitor/
├── backend/
│   ├── application/
│   │   ├── ai/                    # AI 模块核心
│   │   │   ├── Gateway.php        # 统一网关
│   │   │   ├── CircuitBreaker.php # 熔断器
│   │   │   ├── Provider/          # AI 服务商实现
│   │   │   ├── Strategy/          # 路由策略
│   │   │   └── Service/           # 业务服务
│   │   ├── admin/controller/      # 管理后台
│   │   ├── api/controller/        # API 接口
│   │   └── command/               # 定时任务
│   ├── config/
│   ├── database/migrations/
│   └── route/
├── frontend/                      # UniAPP 前端 (TODO)
├── docs/                          # 文档
├── scripts/                       # 部署脚本
├── LICENSE
├── README.md
└── README_CN.md
```

## 📊 数据库表

| 表名 | 说明 |
|------|------|
| `ai_provider_config` | AI 服务商配置 |
| `ai_analysis_result` | AI 分析结果 |
| `ai_report` | AI 报告存档 |
| `ai_prompt_template` | Prompt 模板 |
| `ai_auto_action_rule` | 自动化处置规则 |

## 🔌 API 接口

### 风险分析

```http
POST /api/ai/analysis/risk
Content-Type: application/json

{
  "asset_id": 1,
  "asset_type": "trademark"
}
```

### 报告生成

```http
POST /api/ai/report/daily
Content-Type: application/json

{
  "date": "2026-04-18"
}
```

### 分析历史

```http
GET /api/ai/analysis/history?asset_id=1&limit=20
```

## ⚙️ 配置说明

### AI 服务商配置

编辑 `backend/config/ai.php`:

```php
return [
    'providers' => [
        'aliyun' => [
            'enabled' => true,
            'api_key' => 'your-api-key',
            'weight' => 60,
        ],
        'baidu' => [
            'enabled' => false,
            'api_key' => 'your-api-key',
            'api_secret' => 'your-api-secret',
            'weight' => 30,
        ],
    ],
];
```

### 定时任务

```bash
# 每天凌晨 2 点执行 AI 监测
0 2 * * * cd /path/to/asset-ai-monitor/backend && php think ai:monitor
```

## 📄 许可证

本项目采用 [MIT 许可证](LICENSE)

## 🤝 贡献

欢迎提交 Issue 和 Pull Request！

## 📧 联系

- 项目地址：https://github.com/your-org/asset-ai-monitor
- 问题反馈：https://github.com/your-org/asset-ai-monitor/issues

---

**Made with ❤️ by Enterprise Asset AI Monitor Team**
