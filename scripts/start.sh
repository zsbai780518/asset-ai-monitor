#!/bin/bash
# +----------------------------------------------------------------------
# | 快速启动脚本（开发环境）
# +----------------------------------------------------------------------

set -e

echo "启动 AI 模块开发环境..."

# 启动 ThinkPHP 内置服务器
cd backend
echo "后端服务：http://localhost:8000"
php think run --host 0.0.0.0 --port 8000 &

# 等待启动
sleep 2

echo ""
echo "=========================================="
echo "开发环境已启动"
echo "=========================================="
echo "后端 API: http://localhost:8000"
echo "管理后台：http://localhost:8000/admin"
echo ""
echo "测试接口:"
echo "  curl http://localhost:8000/api/ai/analysis/history"
echo ""
echo "按 Ctrl+C 停止服务"
