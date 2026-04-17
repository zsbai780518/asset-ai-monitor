#!/bin/bash
# +----------------------------------------------------------------------
# | AI 模块部署脚本
# +----------------------------------------------------------------------

set -e

echo "=========================================="
echo "企业数字资产监控系统 - AI 模块部署"
echo "=========================================="

# 检查 PHP 版本
echo "[1/6] 检查 PHP 版本..."
php -v | head -1

# 检查 ThinkPHP 环境
echo "[2/6] 检查 ThinkPHP 环境..."
cd backend
if [ ! -f "think" ]; then
    echo "错误：未找到 think 命令，请确保在正确的目录运行"
    exit 1
fi

# 执行数据库迁移
echo "[3/6] 执行数据库迁移..."
php think migrate:run

# 检查配置文件
echo "[4/6] 检查配置文件..."
if [ ! -f "config/ai.php" ]; then
    echo "警告：config/ai.php 不存在，请手动创建"
fi

# 设置目录权限
echo "[5/6] 设置目录权限..."
chmod -R 755 runtime
chmod -R 755 public

# 清理缓存
echo "[6/6] 清理缓存..."
php think clear

echo ""
echo "=========================================="
echo "部署完成！"
echo "=========================================="
echo ""
echo "下一步："
echo "1. 登录管理后台配置 AI 服务商 API 密钥"
echo "2. 测试 AI 分析接口：curl -X POST http://localhost/api/ai/analysis/risk"
echo "3. 设置定时任务：crontab -e"
echo ""
echo "定时任务配置示例："
echo "0 2 * * * cd $(pwd) && php think ai:monitor"
echo ""
