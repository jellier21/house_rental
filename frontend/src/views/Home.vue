<template>
  <div class="auth-page">
    <header class="auth-head">
      <h1>房屋信息租赁发布系统</h1>
    </header>

    <div class="auth-card">
      <div v-if="role === 'tenant'" class="mode-tabs">
        <button type="button" class="mode-tab" :class="{ active: mode === 'login' }"
                @click="switchMode('login')">登录</button>
        <button type="button" class="mode-tab" :class="{ active: mode === 'register' }"
                @click="switchMode('register')">注册</button>
      </div>

      <h2 class="card-title">{{ mode === 'register' ? '租客注册' : roleLabel + '登录' }}</h2>

      <form @submit.prevent="submit">
        <div class="field">
          <label>用户名</label>
          <input v-model.trim="form.username" placeholder="请输入账号" autocomplete="username" />
        </div>
        <div class="field">
          <label>密码</label>
          <input v-model="form.password" type="password"
                 :placeholder="mode === 'register' ? '设置密码（6-32 位）' : '请输入密码'"
                 :autocomplete="mode === 'register' ? 'new-password' : 'current-password'" />
        </div>

        <template v-if="mode === 'register'">
          <div class="field">
            <label>确认密码</label>
            <input v-model="form.confirm" type="password" placeholder="再次输入密码" autocomplete="new-password" />
          </div>
          <div class="field">
            <label>姓名（选填）</label>
            <input v-model.trim="form.name" placeholder="您的称呼" />
          </div>
          <div class="field">
            <label>手机号（选填）</label>
            <input v-model.trim="form.phone" placeholder="手机号" />
          </div>
          <div class="field">
            <label>邮箱（选填）</label>
            <input v-model.trim="form.email" placeholder="邮箱" />
          </div>
        </template>

        <p v-if="error" class="error">{{ error }}</p>
        <button type="submit" class="submit" :disabled="loading">
          {{ loading ? (mode === 'register' ? '注册中…' : '登录中…') : (mode === 'register' ? '注册' : '登录') }}
        </button>
      </form>


      <div class="role-dots" role="tablist" aria-label="选择角色">
        <button v-for="r in ROLES" :key="r.key" type="button" class="dot"
                :class="{ active: role === r.key }" :title="r.label"
                :aria-label="r.label" aria-selected="role === r.key"
                @click="switchRole(r.key)"></button>
      </div>
      <p class="role-caption">{{ roleLabel }} · {{ roleDesc }}</p>
    </div>

<!--    <p v-if="isLoggedIn" class="logged-in">-->
<!--      你已登录（{{ state.name || state.username }}）·-->
<!--      <router-link :to="'/' + state.role">进入 {{ roleNames[state.role] || state.role }} 首页</router-link>-->
<!--    </p>-->
  </div>
</template>

<script setup>
import { reactive, ref, computed } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { adminLogin } from '../api/admin'
import { landlordLogin } from '../api/landlord'
import { tenantLogin, tenantRegister } from '../api/tenant'
import { setSession, state, isLoggedIn } from '../stores/auth'

/**
 * 统一登录/注册首页（一个页面覆盖三角色 + 租客注册）
 * - 卡片底部圆点切换角色；租客角色下顶部出现"登录/注册"二级切换栏
 * - 支持 /?role=admin&mode=register 预选（旧登录地址重定向带参进入）
 */
const router = useRouter()
const route = useRoute()

const ROLES = [
  { key: 'tenant', label: '租客', desc: '提供更好的住所', home: '/tenant/houses' },
  { key: 'landlord', label: '房主', desc: '闲置房子？来变现吧', home: '/landlord/houses' },
  { key: 'admin', label: '管理员', desc: '管理后台', home: '/admin/landlords' }
]
const roleNames = { tenant: '租客', landlord: '房主', admin: '管理员' }

const role = ref('tenant')
const mode = ref('login') // 'login' | 'register'（注册仅租客）
const form = reactive({ username: '', password: '', confirm: '', name: '', phone: '', email: '' })
const error = ref('')
const loading = ref(false)

const roleLabel = computed(() => roleNames[role.value])
const roleDesc = computed(() => (ROLES.find((r) => r.key === role.value) || {}).desc || '')

// 从查询参数预选角色/模式（旧地址重定向：/admin/login → /?role=admin）
if (route.query.role && roleNames[route.query.role]) {
  role.value = route.query.role
}
if (route.query.mode === 'register' && role.value === 'tenant') {
  mode.value = 'register'
}

function switchRole(key) {
  if (role.value === key) return
  role.value = key
  mode.value = 'login' // 切换角色统一回到登录
  error.value = ''
  form.password = ''
  form.confirm = ''
}

function switchMode(next) {
  if (mode.value === next) return
  mode.value = next
  error.value = ''
  form.password = ''
  form.confirm = ''
}

async function submit() {
  error.value = ''
  if (!form.username || !form.password) {
    error.value = '请输入用户名和密码'
    return
  }

  // ---------- 注册（仅租客） ----------
  if (mode.value === 'register') {
    if (!/^[A-Za-z0-9_]{3,20}$/.test(form.username)) {
      error.value = '用户名需为 3-20 位字母/数字/下划线'
      return
    }
    if (form.password.length < 6 || form.password.length > 32) {
      error.value = '密码长度需为 6-32 位'
      return
    }
    if (form.password !== form.confirm) {
      error.value = '两次输入的密码不一致'
      return
    }
    loading.value = true
    try {
      const res = await tenantRegister({
        username: form.username,
        password: form.password,
        name: form.name,
        phone: form.phone,
        email: form.email
      })
      // 注册成功即自动登录（后端已写 Session）
      setSession('tenant', res.data)
      router.push('/tenant/houses')
    } catch (e) {
      error.value = e.message
    } finally {
      loading.value = false
    }
    return
  }

  // ---------- 登录（三角色） ----------
  loading.value = true
  try {
    let res
    if (role.value === 'admin') {
      res = await adminLogin(form.username, form.password)
    } else if (role.value === 'landlord') {
      res = await landlordLogin(form.username, form.password)
    } else {
      res = await tenantLogin(form.username, form.password)
    }
    setSession(role.value, res.data)
    router.push((ROLES.find((r) => r.key === role.value) || {}).home)
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.auth-page {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 56px 24px;
  box-sizing: border-box;
  background: #f6f7f9;
  font-family: sans-serif;
}

.auth-head {
  text-align: center;
  margin-bottom: 40px;
}
.auth-head h1 {
  margin: 0 0 10px;
  font-size: 30px;
  color: #202124;
  letter-spacing: 1px;
}
.subtitle {
  margin: 0;
  color: #8a8f98;
  font-size: 14px;
}

.auth-card {
  width: 100%;
  max-width: 400px;
  background: #fff;
  border: 1px solid #e8eaed;
  border-radius: 14px;
  padding: 32px 34px 26px;
  box-shadow: 0 8px 28px rgba(32, 33, 36, 0.10), 0 1px 3px rgba(32, 33, 36, 0.06);
  box-sizing: border-box;
}

/* 二级切换栏：登录 / 注册（下划线式） */
.mode-tabs {
  display: flex;
  justify-content: center;
  gap: 8px;
  margin-bottom: 6px;
}
.mode-tab {
  border: none;
  background: none;
  padding: 6px 18px;
  font-size: 14px;
  color: #8a8f98;
  cursor: pointer;
  border-bottom: 2px solid transparent;
  margin-bottom: -1px;
}
.mode-tab.active {
  color: #1a73e8;
  font-weight: 600;
  border-bottom-color: #1a73e8;
}

.card-title {
  margin: 10px 0 22px;
  text-align: center;
  font-size: 20px;
  color: #202124;
}

.field {
  margin-bottom: 15px;
}
.field label {
  display: block;
  margin-bottom: 6px;
  font-size: 13px;
  color: #5f6368;
}
.field input {
  width: 100%;
  box-sizing: border-box;
  padding: 10px 12px;
  border: 1px solid #d0d7de;
  border-radius: 8px;
  font-size: 14px;
  outline: none;
  transition: border-color 0.15s;
}
.field input:focus {
  border-color: #1a73e8;
}

.error {
  margin: 0 0 12px;
  font-size: 13px;
  color: #d93025;
}

.submit {
  width: 100%;
  padding: 11px 0;
  border: none;
  border-radius: 8px;
  background: #1a73e8;
  color: #fff;
  font-size: 15px;
  cursor: pointer;
  transition: background 0.15s;
}
.submit:hover:not(:disabled) {
  background: #1765cc;
}
.submit:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

/* 圆点切换栏：卡片底部 */
.role-dots {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 16px;
  margin-top: 26px;
  padding-top: 20px;
  border-top: 1px solid #f0f1f3;
}
.dot {
  width: 10px;
  height: 10px;
  padding: 0;
  border: none;
  border-radius: 50%;
  background: #dadce0;
  cursor: pointer;
  transition: transform 0.15s, background 0.15s;
}
.dot:hover {
  background: #bdc1c6;
}
.dot.active {
  background: #1a73e8;
  transform: scale(1.3);
}
.role-caption {
  margin: 12px 0 0;
  text-align: center;
  font-size: 12px;
  color: #8a8f98;
}

.logged-in {
  margin-top: 30px;
  color: #5f6368;
  font-size: 14px;
}
.logged-in a {
  color: #1a73e8;
  text-decoration: none;
}
</style>
