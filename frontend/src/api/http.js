import axios from 'axios'
import { clearSession } from '../stores/auth'

// 统一的 Axios 实例：API 基础地址来自环境配置（.env）
// withCredentials 保证 Session Cookie 随请求发送（前后端分离关键）
const http = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || '/backend',
  timeout: 10000,
  withCredentials: true,
  headers: {
    'Content-Type': 'application/x-www-form-urlencoded'
  }
})

// 响应拦截器：统一处理 { code, message, data }
http.interceptors.response.use(
  (response) => {
    const res = response.data
    if (res && typeof res.code !== 'undefined') {
      if (res.code === 200) {
        return res
      }
      // 登录失效：清理前端登录态并回到首页（重新登录）
      if (res.code === 401) {
        clearSession()
        if (window.location.pathname !== '/') {
          window.location.href = '/'
        }
      }
      // 业务错误（参数错误、无权限、不存在等）统一提示
      return Promise.reject(new Error(res.message || '请求失败'))
    }
    return res
  },
  (error) => {
    // HTTP 层错误统一转为友好提示
    const status = error.response && error.response.status
    const msg =
      (error.response && error.response.data && error.response.data.message) ||
      (status === 401 ? '未登录或登录已失效' : '网络异常')
    if (status === 401) {
      clearSession()
      if (window.location.pathname !== '/') {
        window.location.href = '/'
      }
    }
    return Promise.reject(new Error(msg))
  }
)

export default http