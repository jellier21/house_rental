import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

// Vite 配置：本地开发代理到 PHP 后端，规避跨域（生产环境由后端 CORS 处理）
// 端口按需修改；/api 前缀可选，这里直接代理 /backend 便于贴近目录
export default defineConfig({
  plugins: [vue()],
  server: {
    port: 5173,
    proxy: {
      // 前端请求 /backend/... 转发到 PHP 开发服务器
      '/backend': {
        // 本机 phpStudy 后端（阶段 8 沙箱测试用的是 localhost:8081，本机请按实际地址修改）
        target: 'http://housesystem.top',
        changeOrigin: true,
        // phpStudy 站点根目录 = backend/（见 README），所以转发时要剥掉 /backend 前缀：
        // /backend/landlord/login.php → http://housesystem.top/landlord/login.php
        rewrite: (path) => path.replace(/^\/backend/, '')
      },
      // 房屋图片静态文件：前端 img src 为 /uploads/houses/xxx（main_image 路径）
      // 站点根目录 = backend/，所以 housesystem.top/uploads/... 直接命中，无需剥前缀
      '/uploads': {
        target: 'http://housesystem.top',
        changeOrigin: true
      }
    }
  }
})