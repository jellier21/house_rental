import { reactive } from 'vue'

/**
 * 前端登录态 store（阶段 9 后按需求变更：刷新不掉登录，24 小时内有效）
 *
 * 说明（答辩口径）：
 *  - 真正的权限校验在后端 Session 完成（教材第 8 章）；前端 store + 路由守卫
 *    只是路由体验优化（未登录跳登录页、不同角色不串门），后端 401/403 才是最终兜底。
 *  - 登录态持久化到 localStorage：只存 role/id/展示名等非敏感字段，
 *    **不存密码、不存会话票据**；刷新页面时从 localStorage 恢复展示态，
 *    再由各角色 Shell 调 profile() 向后端确认会话仍有效。
 *  - 会话有效期由后端控制（config.php：Cookie 与 gc_maxlifetime 均为 24 小时）。
 *    过期后任意接口返回 401，http.js 拦截器自动 clearSession() 并回首页。
 *  - 主动退出会同时销毁后端会话（Auth::logout）并清除 localStorage。
 */

const STORAGE_KEY = 'house_rental_auth'

// 从 localStorage 恢复（无记录 / 解析失败 / 隐私模式均退化为未登录）
function loadPersisted() {
  try {
    const raw = window.localStorage.getItem(STORAGE_KEY)
    return raw ? JSON.parse(raw) : null
  } catch (e) {
    return null
  }
}

const saved = loadPersisted() || {}

const state = reactive({
  role: saved.role || '',        // 'admin' | 'landlord' | 'tenant' | ''
  id: saved.id ?? null,          // 当前角色用户 ID
  name: saved.name || '',        // 展示名（管理员 real_name / 房主 name / 租客 name）
  username: saved.username || '' // 登录账号
})

// 写入/清除持久化（localStorage 不可用时静默退化为纯内存态）
function persist() {
  try {
    if (state.role) {
      window.localStorage.setItem(STORAGE_KEY, JSON.stringify({
        role: state.role,
        id: state.id,
        name: state.name,
        username: state.username
      }))
    } else {
      window.localStorage.removeItem(STORAGE_KEY)
    }
  } catch (e) {
    // 忽略：不影响主流程，仅该环境下刷新后需重新登录
  }
}

export function setSession(role, payload) {
  state.role = role
  state.id = payload[role + '_id'] ?? payload.id ?? null
  state.name = payload.name ?? payload.real_name ?? ''
  state.username = payload.username ?? ''
  persist()
}

export function clearSession() {
  state.role = ''
  state.id = null
  state.name = ''
  state.username = ''
  persist()
}

export function isLoggedIn() {
  return state.role !== ''
}

export { state }
export default {
  state,
  setSession,
  clearSession,
  isLoggedIn
}
