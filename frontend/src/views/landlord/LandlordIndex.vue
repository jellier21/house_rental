<template>
  <div class="shell">
    <aside class="sidebar">
      <div class="brand">房屋租赁系统 · 房主</div>
      <nav>
        <router-link to="/landlord/houses">我的房屋</router-link>
        <router-link to="/landlord/houses/new">发布房源</router-link>
        <router-link to="/landlord/applications">租房申请</router-link>
        <router-link to="/landlord/rentals">租赁管理</router-link>
        <router-link to="/landlord/checkouts">退房申请</router-link>
        <router-link to="/landlord/chat">消息中心</router-link>
        <router-link to="/landlord/profile">个人资料</router-link>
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
import { landlordLogout, landlordProfile } from '../../api/landlord'
import { state, clearSession } from '../../stores/auth'

const router = useRouter()

onMounted(async () => {
  // 刷新后展示态已由 stores/auth.js 从 localStorage 恢复（state.id 存在）：
  // 调 profile 向后端确认会话仍有效并刷新显示名；
  // 若会话已过期（24 小时），返回 401 → http.js 清理登录态并回首页。
  if (!state.id) {
    return
  }
  try {
    const res = await landlordProfile()
    // 不覆盖 role，只补全展示信息
    state.name = res.data.name || ''
  } catch (e) {
    // 401 已在 http.js 处理
  }
})

async function logout() {
  try {
    await landlordLogout()
  } catch (e) {
    // 幂等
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