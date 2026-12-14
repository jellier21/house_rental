import http from './http'

// 统一把对象序列化为 form-urlencoded（对应教材 $_POST / $_GET）
function form(obj) {
  return new URLSearchParams(obj || {}).toString()
}

// ============ 租客端接口（tenant 17 个） ============

/**
 * 注册（成功后后端自动登录，写入 Session）
 * POST /backend/tenant/register.php  { username, password, name?, phone?, email? }
 */
export function tenantRegister(data) {
  return http.post('/tenant/register.php', form(data))
}

/** 租客登录  { username, password } */
export function tenantLogin(username, password) {
  return http.post('/tenant/login.php', form({ username, password }))
}

/** 租客退出 */
export function tenantLogout() {
  return http.post('/tenant/logout.php')
}

/** 个人资料（不含密码/盐） */
export function tenantProfile() {
  return http.get('/tenant/profile.php')
}

/** 修改资料/密码（name/phone/email 为空表示置空，须回传当前值） */
export function tenantProfileUpdate(data) {
  return http.post('/tenant/profile_update.php', form(data))
}

/**
 * 浏览可租房源（公开，无需登录）
 * 参数：{ keyword?, page?, page_size? }
 */
export function tenantHouseList(params) {
  return http.get('/tenant/house_list.php', { params })
}

/** 房屋详情（公开，含房主姓名/电话） */
export function tenantHouseDetail(houseId) {
  return http.get('/tenant/house_detail.php', { params: { house_id: houseId } })
}

/**
 * 提交租房申请
 * 参数：{ house_id, expected_move_in_date, rental_months (1-60), message? }
 */
export function tenantApplicationAdd(data) {
  return http.post('/tenant/application_add.php', form(data))
}

/**
 * 我的租房申请列表
 * 参数：{ status?:'pending'|'approved'|'rejected'|'cancelled', page?, page_size? }
 */
export function tenantApplicationList(params) {
  return http.get('/tenant/application_list.php', { params })
}

/** 取消待处理申请  { application_id } */
export function tenantApplicationCancel(applicationId) {
  return http.post('/tenant/application_cancel.php', form({ application_id: applicationId }))
}

/**
 * 当前租赁（返回单个对象或 null）
 * data: { id, house_title, ..., status:'active'|'checkout_pending', remaining_days, display_status }
 */
export function tenantCurrentRental() {
  return http.get('/tenant/current_rental.php')
}

/** 历史租赁（仅 completed，分页） */
export function tenantRentalHistory(params) {
  return http.get('/tenant/rental_history.php', { params })
}

/** 提交退房申请  { reason } */
export function tenantCheckoutAdd(reason) {
  return http.post('/tenant/checkout_add.php', form({ reason }))
}

/** 退房申请详情（仅自己） */
export function tenantCheckoutDetail(checkoutId) {
  return http.get('/tenant/checkout_detail.php', { params: { checkout_id: checkoutId } })
}

/** 租客会话列表 */
export function tenantConversationList() {
  return http.get('/tenant/conversation_list.php')
}

/** 查看某房主会话消息（分页，自动标对方已读） */
export function tenantMessageList(params) {
  return http.get('/tenant/message_list.php', { params })
}

/** 租客发送消息  { landlord_id, content } */
export function tenantMessageSend(landlordId, content) {
  return http.post('/tenant/message_send.php', form({ landlord_id: landlordId, content }))
}