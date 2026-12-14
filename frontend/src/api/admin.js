import http from './http'

// 统一把对象序列化为 form-urlencoded（对应教材 $_POST / $_GET）
function form(obj) {
  return new URLSearchParams(obj || {}).toString()
}

// ============ 管理员端接口（admin 7 个） ============

/**
 * 管理员登录
 * POST /backend/admin/login.php  { username, password }
 * @returns {code,message,data:{admin_id,username,real_name}}
 */
export function adminLogin(username, password) {
  return http.post('/admin/login.php', form({ username, password }))
}

/**
 * 管理员退出
 * POST /backend/admin/logout.php
 */
export function adminLogout() {
  return http.post('/admin/logout.php')
}

/**
 * 房主列表（分页/搜索/状态过滤）
 * GET /backend/admin/landlord_list.php
 * 参数：keyword 可选、status 可选 '0'/'1'、page 默认1、page_size 默认10
 */
export function landlordList(params) {
  return http.get('/admin/landlord_list.php', { params })
}

/**
 * 房主详情（含 stats：house_count / active_rental_count）
 * GET /backend/admin/landlord_detail.php?landlord_id=
 */
export function landlordDetail(landlordId) {
  return http.get('/admin/landlord_detail.php', { params: { landlord_id: landlordId } })
}

/**
 * 添加房主
 * POST /backend/admin/landlord_add.php  { username, password, name?, phone?, email? }
 */
export function landlordAdd(data) {
  return http.post('/admin/landlord_add.php', form(data))
}

/**
 * 修改房主资料（password 传则重置密码）
 * POST /backend/admin/landlord_update.php  { landlord_id, name?, phone?, email?, password? }
 */
export function landlordUpdate(data) {
  return http.post('/admin/landlord_update.php', form(data))
}

/**
 * 禁用/恢复房主
 * POST /backend/admin/landlord_status.php  { landlord_id, action:'disable'|'enable' }
 */
export function landlordStatus(landlordId, action) {
  return http.post('/admin/landlord_status.php', form({ landlord_id: landlordId, action }))
}