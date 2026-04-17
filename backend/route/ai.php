<?php
// +----------------------------------------------------------------------
// | AI 模块路由配置
// +----------------------------------------------------------------------

use think\facade\Route;

// API 路由
Route::group('api/ai', function () {
    // 分析接口
    Route::post('analysis/risk', 'AiAnalysis/risk');
    Route::post('analysis/batch-risk', 'AiAnalysis/batchRisk');
    Route::get('analysis/history', 'AiAnalysis/history');
    
    // 报告接口
    Route::post('report/daily', 'AiAnalysis/dailyReport');
    Route::post('report/weekly', 'AiAnalysis/weeklyReport');
    Route::post('report/monthly', 'AiAnalysis/monthlyReport');
    Route::get('report/list', 'AiAnalysis/reportList');
    Route::get('report/detail/<id>', 'AiAnalysis/reportDetail');
})->middleware([\app\middleware\CheckToken::class]);

// 管理后台路由
Route::group('admin/ai', function () {
    Route::get('provider', 'AiProvider/index');
    Route::get('provider/add', 'AiProvider/add');
    Route::post('provider/add', 'AiProvider/add');
    Route::get('provider/edit/<id>', 'AiProvider/edit');
    Route::post('provider/edit/<id>', 'AiProvider/edit');
    Route::post('provider/delete/<id>', 'AiProvider/delete');
    Route::post('provider/test/<id>', 'AiProvider/test');
    Route::post('provider/toggle/<id>', 'AiProvider/toggle');
});
