import http from './http'

// 统一把对象序列化为 form-urlencoded（对应教材 $_POST / $_GET）
function form(obj) {
  return new URLSearchParams(obj || {}).toString()
}

// ============ 房主端接口（landlord 19 个） ============

/** 房主登录  { username, password } */
export function landlordLogin(username, password) {
  return http.post('/landlord/login.php', form({ username, password }))
}

/** 房主退出 */
export function landlordLogout() {
  return http.post('/landlord/logout.php')
}

/** 个人资料（不含密码/盐） */
export function landlordProfile() {
  return http.get('/landlord/profile.php')
}

/**
 * 修改资料/密码
 * 注意：name/phone/email 为空表示置空，必须回传当前值
 * 参数：{ name, phone, email, password?, old_password? }
 */
export function landlordProfileUpdate(data) {
  return http.post('/landlord/profile_update.php', form(data))
}

/**
 * 我的房屋列表
 * 参数：{ status?:'available'|'rented'|'offline', keyword?, page?, page_size? }
 */
export function landlordHouseList(params) {
  return http.get('/landlord/house_list.php', { params })
}

/** 房屋详情（仅自己的） */
export function landlordHouseDetail(houseId) {
  return http.get('/landlord/house_detail.php', { params: { house_id: houseId } })
}

/**
 * 发布房屋
 * 参数：{ title, city, address, room_type, rent, deposit?, area?, description?, main_image? }
 */
export function landlordHouseAdd(data) {
  return http.post('/landlord/house_add.php', form(data))
}

/**
 * 修改房屋（rented 房屋只允许改描述/主图）
 * 参数：{ house_id, title?, ..., rent?, deposit?, area?, description?, main_image? }
 */
export function landlordHouseUpdate(data) {
  return http.post('/landlord/house_update.php', form(data))
}

/** 删除（逻辑）未出租房屋 */
export function landlordHouseDelete(houseId) {
  return http.post('/landlord/house_delete.php', form({ house_id: houseId }))
}

/** 上架/下架  { house_id, action:'onsale'|'offsale' } */
export function landlordHouseStatus(houseId, action) {
  return http.post('/landlord/house_status.php', form({ house_id: houseId, action }))
}

/**
 * 上传/替换房屋主图（multipart/form-data）
 * 返回 data.path = '/uploads/houses/xxx.jpg'
 */
export function landlordHouseImageUpload(houseId, file) {
  const fd = new FormData()
  fd.append('house_id', houseId)
  fd.append('image', file)
  return http.post('/landlord/house_image_upload.php', fd, {
    headers: { 'Content-Type': 'multipart/form-data' }
  })
}

/**
 * 自己房屋的租房申请列表
 * 参数：{ status?:'pending'|'approved'|'rejected'|'cancelled', page?, page_size? }
 */
export function landlordApplicationList(params) {
  return http.get('/landlord/application_list.php', { params })
}

/**
 * 处理租房申请  { application_id, action:'approve'|'reject', remark? }
 * approve 走后端事务
 */
export function landlordApplicationHandle(data) {
  return http.post('/landlord/application_handle.php', form(data))
}

/**
 * 租赁列表
 * 参数：{ type?:'active'|'expiring'|'expired'|'checkout_pending'|'completed', page?, page_size? }
 */
export function landlordRentalList(params) {
  return http.get('/landlord/rental_list.php', { params })
}

/**
 * 退房申请列表
 * 参数：{ status?:'pending'|'approved'|'rejected'|'cancelled', page?, page_size? }
 */
export function landlordCheckoutList(params) {
  return http.get('/landlord/checkout_list.php', { params })
}

/**
 * 处理退房  { checkout_id, action:'approve'|'reject', remark? }
 * approve 走后端事务（租赁->completed、房屋->available）
 */
export function landlordCheckoutHandle(data) {
  return http.post('/landlord/checkout_handle.php', form(data))
}

/** 房主会话列表 */
export function landlordConversationList() {
  return http.get('/landlord/conversation_list.php')
}

/** 查看某租客会话消息（分页，自动标对方已读） */
export function landlordMessageList(params) {
  return http.get('/landlord/message_list.php', { params })
}

/** 房主发送消息  { tenant_id, content } */
export function landlordMessageSend(tenantId, content) {
  return http.post('/landlord/message_send.php', form({ tenant_id: tenantId, content }))
}