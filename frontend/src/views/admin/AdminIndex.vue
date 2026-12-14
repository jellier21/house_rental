<template>
  <div class="shell">
    <aside class="sidebar">
      <div class="brand">房屋租赁系统 · 管理员</div>
      <nav>
        <router-link to="/admin/landlords">房主管理</router-link>
        <router-link to="/admin/landlords/new">添加房主</router-link>
      </nav>
      <div class="user-box">
        <span class="user-name">{{ state.name || state.username }}</span>
        <a href="#" class="logout" @click.prevent="logout">退出登录</a>
      </div>
    </aside>
    <main class="content">
      <router-view />
    </main>
  </div>
</template>

<script setup>
import { onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { adminLogout, landlordList } from '../../api/admin'
import { state, clearSession } from '../../stores/auth'

const router = useRouter()

onMounted(async () => {
  // 刷新后展示态已由 stores/auth.js 从 localStorage 恢复（state.id 存在）：
  // 用一个轻量接口（房主列表第一页）确认后端会话仍有效。
  // 若 401（会话过期 24 小时），http.js 拦截器会清登录态并跳回首页。
  if (!state.id) {
    return
  }
  try {
    await landlordList({ page: 1, page_size: 1 })
  } catch (e) {
    // 401 已在 http.js 处理
  }
})

async function logout() {
  try {
    await adminLogout()
  } catch (e) {
    // 退出失败也继续（幂等）
  }
  clearSession()
  router.push('/')
}
</script>

<style scoped>
.shell {
  display: flex;
  min-height: 100vh;
  font-family: sans-serif;
}
.sidebar {
  width: 200px;
  background: #2b3a4a;
  color: #fff;
  padding: 20px 0;
  display: flex;
  flex-direction: column;
}
.brand {
  padding: 0 20px 16px;
  font-size: 15px;
  font-weight: 600;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
  margin-bottom: 12px;
}
.sidebar nav {
  flex: 1;
  display: flex;
  flex-direction: column;
}
.sidebar nav a {
  color: #c3cdd8;
  text-decoration: none;
  padding: 10px 20px;
  font-size: 14px;
}
.sidebar nav a:hover {
  background: rgba(255, 255, 255, 0.06);
  color: #fff;
}
.sidebar nav a.router-link-active {
  background: #1a73e8;
  color: #fff;
}
.user-box {
  padding: 14px 20px;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.user-name {
  font-size: 13px;
  color: #c3cdd8;
}
.logout {
  color: #ff9d9d;
  font-size: 13px;
  text-decoration: none;
}
.content {
  flex: 1;
  padding: 24px 32px;
  background: #f8f9fa;
}
</style>