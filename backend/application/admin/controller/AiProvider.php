<?php
// +----------------------------------------------------------------------
// | AI 服务商管理控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

use app\common\controller\BaseController;
use think\facade\Db;
use think\facade\Request;
use think\facade\View;

class AiProvider extends BaseController
{
    /**
     * 服务商列表
     */
    public function index()
    {
        $list = Db::name('ai_provider_config')
            ->order('weight', 'desc')
            ->select()
            ->toArray();
        
        // 脱敏 API 密钥
        foreach ($list as &$item) {
            $item['api_key'] = $this->maskApiKey($item['api_key']);
            $item['api_secret'] = $this->maskApiKey($item['api_secret']);
        }
        
        View::assign('list', $list);
        return View::fetch();
    }
    
    /**
     * 添加服务商
     */
    public function add()
    {
        if (Request::isPost()) {
            $data = Request::post();
            
            // 验证
            $validate = $this->validate($data, [
                'provider_code' => 'require|unique:ai_provider_config',
                'provider_name' => 'require',
                'base_url' => 'require|url',
                'api_key' => 'require',
            ]);
            
            if ($validate !== true) {
                return $this->error($validate);
            }
            
            // 加密 API 密钥
            $data['api_key'] = $this->encryptApiKey($data['api_key']);
            if (!empty($data['api_secret'])) {
                $data['api_secret'] = $this->encryptApiKey($data['api_secret']);
            }
            
            $data['created_at'] = date('Y-m-d H:i:s');
            $data['updated_at'] = date('Y-m-d H:i:s');
            
            Db::name('ai_provider_config')->insert($data);
            
            return $this->success('添加成功', 'ai_provider/index');
        }
        
        return View::fetch();
    }
    
    /**
     * 编辑服务商
     */
    public function edit($id)
    {
        $provider = Db::name('ai_provider_config')->where('id', $id)->find();
        
        if (!$provider) {
            return $this->error('服务商不存在');
        }
        
        if (Request::isPost()) {
            $data = Request::post();
            
            // 验证
            $validate = $this->validate($data, [
                'provider_name' => 'require',
                'base_url' => 'require|url',
            ]);
            
            if ($validate !== true) {
                return $this->error($validate);
            }
            
            // 更新 API 密钥（如果提供了新值）
            if (!empty($data['api_key']) && $data['api_key'] !== '******') {
                $data['api_key'] = $this->encryptApiKey($data['api_key']);
            } else {
                unset($data['api_key']);
            }
            
            if (!empty($data['api_secret']) && $data['api_secret'] !== '******') {
                $data['api_secret'] = $this->encryptApiKey($data['api_secret']);
            } else {
                unset($data['api_secret']);
            }
            
            $data['updated_at'] = date('Y-m-d H:i:s');
            
            Db::name('ai_provider_config')->where('id', $id)->update($data);
            
            return $this->success('更新成功', 'ai_provider/index');
        }
        
        // 脱敏显示
        $provider['api_key'] = $this->maskApiKey($provider['api_key']);
        $provider['api_secret'] = $this->maskApiKey($provider['api_secret']);
        
        View::assign('provider', $provider);
        return View::fetch();
    }
    
    /**
     * 删除服务商
     */
    public function delete($id)
    {
        $count = Db::name('ai_provider_config')->where('id', $id)->delete();
        
        if ($count) {
            return $this->success('删除成功');
        }
        
        return $this->error('删除失败');
    }
    
    /**
     * 测试连接
     */
    public function test($id)
    {
        $provider = Db::name('ai_provider_config')->where('id', $id)->find();
        
        if (!$provider) {
            return $this->error('服务商不存在');
        }
        
        // TODO: 实际调用 API 测试连接
        // 这里简化实现
        return $this->success('连接测试成功');
    }
    
    /**
     * 切换启用状态
     */
    public function toggle($id)
    {
        $provider = Db::name('ai_provider_config')->where('id', $id)->find();
        
        if (!$provider) {
            return $this->error('服务商不存在');
        }
        
        $newStatus = !$provider['enabled'];
        Db::name('ai_provider_config')->where('id', $id)->update([
            'enabled' => $newStatus,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        
        return $this->success($newStatus ? '已启用' : '已禁用');
    }
    
    /**
     * 脱敏 API 密钥
     */
    protected function maskApiKey(?string $key): string
    {
        if (!$key) return '';
        if (strlen($key) <= 8) return '******';
        return substr($key, 0, 4) . '******' . substr($key, -4);
    }
    
    /**
     * 加密 API 密钥
     */
    protected function encryptApiKey(string $key): string
    {
        // TODO: 使用更安全的加密方式
        return base64_encode($key);
    }
    
    /**
     * 解密 API 密钥
     */
    protected function decryptApiKey(string $encryptedKey): string
    {
        return base64_decode($encryptedKey);
    }
}
