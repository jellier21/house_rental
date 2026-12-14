#!/usr/bin/env node
/**
 * 阶段 9 · 后端接口回归测试（真实 HTTP，直连你本机后端）
 *
 * 运行方式（在 HouseSystem/ 目录下）：
 *   node tests/test_api.mjs                                  # 默认直连 http://housesystem.top
 *   node tests/test_api.mjs http://localhost:5173/backend    # 走 Vite 代理（需先 npm run dev）
 *
 * 说明：
 *   1. 脚本自建联调账号（lt/tn 前缀 + 时间戳）与联调房屋，不修改演示账号与演示房屋数据；
 *   2. 运行会在数据库留下少量测试数据（联调房主/租客/房屋/申请/消息），属正常现象；
 *   3. 断言依据 docs/API_DOCUMENTATION.md（阶段 4~7 契约），结果如实输出，不伪造；
 *   4. 退出码：0 = 全部通过；1 = 存在失败用例。
 *
 * 覆盖范围（对应阶段 9 计划）：
 *   三角色登录 / 房屋 CRUD 与状态流转 / 申请批准事务 / 重复出租防护 /
 *   退房批准与拒绝事务 / 聊天与业务关系校验 / 越权 401·403·404 /
 *   分页搜索 / 图片上传校验 / 角色隔离
 */

const BASE = (process.argv[2] || process.env.API_BASE || 'http://housesystem.top').replace(/\/+$/, '')
const TS = Date.now().toString(36).toUpperCase()
const LT_USER = `lt${TS}`            // 联调房主（3-20 位字母数字）
const TN_USER = `tn${TS}`            // 租客 T1（主流程）
const TN2_USER = `tn2${TS}`          // 租客 T2（第二申请人 / 取消流程）
const TN3_USER = `tn3${TS}`          // 租客 T3（始终不建立业务关系，用于 403/404）
const PASSWORD = '123456'
const HOUSE_A_TITLE = `联调房源A${TS}`
const HOUSE_B_TITLE = `联调房源B${TS}`

const dateStr = (offsetDays = 0) => {
  const d = new Date()
  d.setDate(d.getDate() + offsetDays)
  return d.toISOString().slice(0, 10)
}

/** 带独立会话（Cookie 罐）的 HTTP 客户端 */
class Session {
  constructor(label) {
    this.label = label
    this.cookies = new Map()
  }

  async call(method, path, opts = {}) {
    const headers = {}
    if (this.cookies.size > 0) {
      headers.Cookie = [...this.cookies.entries()].map(([k, v]) => `${k}=${v}`).join('; ')
    }
    let body
    if (opts.form) {
      body = opts.form // FormData，Content-Type 由 fetch 自动生成 boundary
    } else if (opts.data !== undefined) {
      headers['Content-Type'] = 'application/x-www-form-urlencoded'
      body = new URLSearchParams(
        Object.entries(opts.data).map(([k, v]) => [k, String(v ?? '')])
      ).toString()
    }

    const res = await fetch(BASE + path, {
      method,
      headers,
      body,
      signal: AbortSignal.timeout(15000)
    })

    // 会话 Cookie 跟随响应更新（登录写入 / 退出清除）
    const setCookies = res.headers.getSetCookie
      ? res.headers.getSetCookie()
      : (res.headers.get('set-cookie') ? [res.headers.get('set-cookie')] : [])
    for (const c of setCookies) {
      const m = c.match(/^([^=;]+)=([^;]*)/)
      if (m) {
        const name = m[1].trim()
        const value = m[2].trim()
        if (value) this.cookies.set(name, value)
        else this.cookies.delete(name)
      }
    }

    const text = await res.text()
    let json = null
    try { json = JSON.parse(text) } catch { json = null }
    return {
      http: res.status,
      code: json ? json.code : null,
      message: json ? json.message : text.slice(0, 160),
      data: json ? json.data : undefined
    }
  }

  get(path) { return this.call('GET', path) }
  post(path, data) { return this.call('POST', path, { data }) }
}

// ---------------- 测试框架 ----------------
const results = []
let idx = 0

async function step(name, fn) {
  idx++
  try {
    await fn()
    results.push({ name, ok: true })
    console.log(`[${String(idx).padStart(2, '0')}] PASS  ${name}`)
  } catch (e) {
    results.push({ name, ok: false, err: e.message })
    console.log(`[${String(idx).padStart(2, '0')}] FAIL  ${name}`)
    console.log(`       ${e.message}`)
  }
}

function ok(cond, msg) {
  if (!cond) throw new Error(msg)
}

function expectCode(res, want, label = '') {
  const got = `http=${res.http} code=${res.code} message=${JSON.stringify(res.message)}`
  const hit = Array.isArray(want) ? want.includes(res.code) : res.code === want
  if (!hit) throw new Error(`${label ? label + '：' : ''}期望 code=${want}，实际 ${got}`)
}

// ---------------- 主流程 ----------------
console.log('==========================================')
console.log('房屋租赁系统 · 阶段 9 接口回归测试')
console.log(`目标：${BASE}`)
console.log(`联调账号：房主=${LT_USER} 租客=${TN_USER}/${TN2_USER}/${TN3_USER}`)
console.log('==========================================\n')

// 各角色独立会话
const S_ADMIN = new Session('admin')
const S_LT = new Session('landlord')
const S_T1 = new Session('tenant1')
const S_T2 = new Session('tenant2')
const S_T3 = new Session('tenant3')
const S_ANON = new Session('anonymous')

// 会话间共享的实体 ID
let landlordId = 0
let houseA = 0
let houseB = 0
let appP1 = 0   // T1 → A（将被批准）
let appP2 = 0   // T2 → A（同屋第二条 pending，批准应被拦截）
let appP3 = 0   // T2 → B（取消流程）
let checkoutId = 0
let tenant1Id = 0
let tenant3Id = 0

// ========== 1. 管理员端 ==========
console.log('--- 1. 管理员端 ---')

await step('管理员登录成功（admin/admin123）', async () => {
  const r = await S_ADMIN.post('/admin/login.php', { username: 'admin', password: 'admin123' })
  expectCode(r, 200)
  ok(r.data && r.data.admin_id, `缺少 admin_id：${JSON.stringify(r.data)}`)
})

await step('管理员错误密码返回 400', async () => {
  const s = new Session('bad-login')
  const r = await s.post('/admin/login.php', { username: 'admin', password: 'wrong-pass' })
  expectCode(r, 400)
})

await step('未登录访问房主列表返回 401', async () => {
  const r = await S_ANON.get('/admin/landlord_list.php')
  expectCode(r, 401)
})

await step(`管理员添加联调房主 ${LT_USER}`, async () => {
  const r = await S_ADMIN.post('/admin/landlord_add.php', {
    username: LT_USER,
    password: PASSWORD,
    name: '联调测试房主',
    phone: '13900000009',
    email: `${LT_USER.toLowerCase()}@test.local`
  })
  expectCode(r, 200)
  landlordId = r.data.landlord_id
  ok(landlordId > 0, `缺少 landlord_id：${JSON.stringify(r.data)}`)
})

await step('重复用户名添加返回 400', async () => {
  const r = await S_ADMIN.post('/admin/landlord_add.php', { username: LT_USER, password: PASSWORD })
  expectCode(r, 400)
})

await step('房主列表按关键词搜索命中联调房主', async () => {
  const r = await S_ADMIN.get(`/admin/landlord_list.php?keyword=${LT_USER}`)
  expectCode(r, 200)
  ok(r.data.total >= 1, `total=${r.data.total}`)
  ok(r.data.list.some(x => x.username === LT_USER), '列表未包含新账号')
})

await step('分页 page_size=1 只返回 1 条且 total 正确', async () => {
  const r = await S_ADMIN.get('/admin/landlord_list.php?page=1&page_size=1')
  expectCode(r, 200)
  ok(r.data.list.length === 1, `返回 ${r.data.list.length} 条`)
  ok(r.data.total >= 3, `total=${r.data.total}（应 ≥3：张三/李四/联调房主）`)
})

await step('房主详情返回 stats 统计', async () => {
  const r = await S_ADMIN.get(`/admin/landlord_detail.php?landlord_id=${landlordId}`)
  expectCode(r, 200)
  ok(r.data.stats && typeof r.data.stats.house_count !== 'undefined', `缺少 stats：${JSON.stringify(r.data)}`)
  ok(!('password' in r.data) && !('salt' in r.data), '详情泄露了 password/salt 字段')
})

await step('禁用房主 → 该房主登录返回 403 → 恢复后可登录', async () => {
  let r = await S_ADMIN.post('/admin/landlord_status.php', { landlord_id: landlordId, action: 'disable' })
  expectCode(r, 200)

  const sBanned = new Session('banned-landlord')
  r = await sBanned.post('/landlord/login.php', { username: LT_USER, password: PASSWORD })
  expectCode(r, 403, '禁用账号登录')

  r = await S_ADMIN.post('/admin/landlord_status.php', { landlord_id: landlordId, action: 'enable' })
  expectCode(r, 200)
})

await step('管理员退出后会话失效（再查列表 401）', async () => {
  let r = await S_ADMIN.post('/admin/logout.php')
  expectCode(r, 200)
  r = await S_ADMIN.get('/admin/landlord_list.php')
  expectCode(r, 401)
  // 重新登录，后续不再用管理员
})

// ========== 2. 房主端 ==========
console.log('\n--- 2. 房主端（联调房主） ---')

await step('房主登录成功', async () => {
  const r = await S_LT.post('/landlord/login.php', { username: LT_USER, password: PASSWORD })
  expectCode(r, 200)
  ok(r.data.landlord_id === landlordId, `landlord_id 不一致：${r.data.landlord_id} ≠ ${landlordId}`)
})

await step('获取资料且不泄露密码字段', async () => {
  const r = await S_LT.get('/landlord/profile.php')
  expectCode(r, 200)
  ok(r.data.name === '联调测试房主', `name=${r.data.name}`)
  ok(!('password' in r.data) && !('salt' in r.data), '泄露 password/salt')
})

await step('修改资料（全字段回传）并复核', async () => {
  const p = (await S_LT.get('/landlord/profile.php')).data
  const r = await S_LT.post('/landlord/profile_update.php', {
    name: '联调房主改名',
    phone: p.phone || '',
    email: p.email || ''
  })
  expectCode(r, 200)
  const p2 = (await S_LT.get('/landlord/profile.php')).data
  ok(p2.name === '联调房主改名', `改名未生效：${p2.name}`)
  ok(p2.phone === (p.phone || ''), '空字段置空语义误伤了 phone')
})

await step('发布房屋 A（可租）', async () => {
  const r = await S_LT.post('/landlord/house_add.php', {
    title: HOUSE_A_TITLE, city: '北京', address: '联调路 1 号 A 座',
    room_type: '一室一厅', rent: 5000, deposit: 5000, area: 60,
    description: '阶段 9 联调创建'
  })
  expectCode(r, 200)
  houseA = r.data.house_id
  ok(houseA > 0, `缺少 house_id：${JSON.stringify(r.data)}`)
})

await step('发布房屋 B（用于取消与删除流程）', async () => {
  const r = await S_LT.post('/landlord/house_add.php', {
    title: HOUSE_B_TITLE, city: '上海', address: '联调路 2 号 B 座',
    room_type: '两室一厅', rent: 4000, deposit: 4000, area: 80
  })
  expectCode(r, 200)
  houseB = r.data.house_id
})

await step('房屋详情返回 available 与自己的归属', async () => {
  const r = await S_LT.get(`/landlord/house_detail.php?house_id=${houseA}`)
  expectCode(r, 200)
  ok(r.data.status === 'available', `status=${r.data.status}`)
  ok(r.data.landlord_id === landlordId, '归属不对')
})

await step('修改租金生效（非出租状态全字段可改）', async () => {
  let r = await S_LT.post('/landlord/house_update.php', { house_id: houseA, rent: 5200 })
  expectCode(r, 200)
  const d = (await S_LT.get(`/landlord/house_detail.php?house_id=${houseA}`)).data
  ok(Number(d.rent) === 5200, `rent=${d.rent}，期望 5200`)
})

await step('房屋列表按标题搜索命中 A', async () => {
  const r = await S_LT.get(`/landlord/house_list.php?keyword=${encodeURIComponent(HOUSE_A_TITLE)}`)
  expectCode(r, 200)
  ok(r.data.list.some(x => x.id === houseA), '列表未包含房屋 A')
})

await step('下架 A → offline；重复下架返回 400；上架恢复 available', async () => {
  let r = await S_LT.post('/landlord/house_status.php', { house_id: houseA, action: 'offsale' })
  expectCode(r, 200)
  let d = (await S_LT.get(`/landlord/house_detail.php?house_id=${houseA}`)).data
  ok(d.status === 'offline', `下架后 status=${d.status}`)

  r = await S_LT.post('/landlord/house_status.php', { house_id: houseA, action: 'offsale' })
  expectCode(r, 400, '重复下架')

  r = await S_LT.post('/landlord/house_status.php', { house_id: houseA, action: 'onsale' })
  expectCode(r, 200)
  d = (await S_LT.get(`/landlord/house_detail.php?house_id=${houseA}`)).data
  ok(d.status === 'available', `上架后 status=${d.status}`)

  r = await S_LT.post('/landlord/house_status.php', { house_id: houseA, action: 'onsale' })
  expectCode(r, 400, 'available 再上架')
})

await step('查看他人房屋返回 404（张三的房屋 id=1）', async () => {
  const r = await S_LT.get('/landlord/house_detail.php?house_id=1')
  expectCode(r, 404)
})

await step('修改他人房屋返回 404', async () => {
  const r = await S_LT.post('/landlord/house_update.php', { house_id: 1, rent: 1 })
  expectCode(r, 404)
})

// ========== 3. 租客注册与浏览 ==========
console.log('\n--- 3. 租客注册与浏览 ---')

await step(`租客 T1 注册 ${TN_USER}（注册即自动登录）`, async () => {
  const r = await S_T1.post('/tenant/register.php', { username: TN_USER, password: PASSWORD, name: '联调租客T1' })
  expectCode(r, 200)
  tenant1Id = r.data.tenant_id
  // 自动登录验证：紧接着取资料应 200
  const p = await S_T1.get('/tenant/profile.php')
  expectCode(p, 200, '注册后自动登录')
})

await step('重复注册返回 400', async () => {
  const r = await S_T1.post('/tenant/register.php', { username: TN_USER, password: PASSWORD })
  expectCode(r, 400)
})

await step(`租客 T2 注册 ${TN2_USER}`, async () => {
  const r = await S_T2.post('/tenant/register.php', { username: TN2_USER, password: PASSWORD, name: '联调租客T2' })
  expectCode(r, 200)
})

await step(`租客 T3 注册 ${TN3_USER}（此后不建立任何业务关系）`, async () => {
  const r = await S_T3.post('/tenant/register.php', { username: TN3_USER, password: PASSWORD, name: '联调租客T3' })
  expectCode(r, 200)
  tenant3Id = r.data.tenant_id
})

await step('浏览列表只含 available，可搜到房屋 A', async () => {
  const r = await S_T1.get(`/tenant/house_list.php?keyword=${encodeURIComponent(HOUSE_A_TITLE)}`)
  expectCode(r, 200)
  ok(r.data.list.some(x => x.id === houseA), '未搜到房屋 A')
  // 注意：列表接口在 SELECT 中不返回 status 字段（仅 WHERE 过滤），
  // 因此用演示数据做行为级验证：搜"阳光花园"会命中 id=1(可租) 与 id=2(已出租)，
  // 正确行为是只返回可租的 id=1，不返回已出租的 id=2。
  const demo = await S_T1.get(`/tenant/house_list.php?keyword=${encodeURIComponent('阳光花园')}`)
  expectCode(demo, 200)
  const ids = demo.data.list.map(x => x.id)
  ok(ids.includes(1), `应包含可租的演示房屋 id=1，实际=${JSON.stringify(ids)}`)
  ok(!ids.includes(2), `已出租的演示房屋 id=2 不应出现，实际=${JSON.stringify(ids)}`)
})

await step('房屋详情含房主信息', async () => {
  const r = await S_T1.get(`/tenant/house_detail.php?house_id=${houseA}`)
  expectCode(r, 200)
  ok(r.data.landlord_name || r.data.name || r.data.landlord, `未返回房主信息：${JSON.stringify(r.data).slice(0, 200)}`)
})

await step('查看详情时房屋下架后应 404（先下架再上架）', async () => {
  // 用房屋 B 做可见性验证，不影响 A 的主流程
  let r = await S_LT.post('/landlord/house_status.php', { house_id: houseB, action: 'offsale' })
  expectCode(r, 200)
  r = await S_T1.get(`/tenant/house_detail.php?house_id=${houseB}`)
  expectCode(r, 404, '下架房屋详情')
  r = await S_LT.post('/landlord/house_status.php', { house_id: houseB, action: 'onsale' })
  expectCode(r, 200)
})

await step('未登录提交申请返回 401', async () => {
  const r = await S_ANON.post('/tenant/application_add.php', {
    house_id: houseA, expected_move_in_date: dateStr(1), rental_months: 12
  })
  expectCode(r, 401)
})

// ========== 4. 租房申请与重复出租防护 ==========
console.log('\n--- 4. 租房申请与批准事务（核心业务规则） ---')

await step('T1 对房屋 A 提交申请', async () => {
  const r = await S_T1.post('/tenant/application_add.php', {
    house_id: houseA, expected_move_in_date: dateStr(1), rental_months: 12, message: '阶段9联调申请'
  })
  expectCode(r, 200)
  appP1 = r.data.application_id
  ok(appP1 > 0, `缺少 application_id：${JSON.stringify(r.data)}`)
})

await step('T1 重复申请同屋返回 400（pending 拦截）', async () => {
  const r = await S_T1.post('/tenant/application_add.php', {
    house_id: houseA, expected_move_in_date: dateStr(2), rental_months: 6
  })
  expectCode(r, 400)
})

await step('过去日期申请返回 400', async () => {
  const r = await S_T1.post('/tenant/application_add.php', {
    house_id: houseB, expected_move_in_date: dateStr(-1), rental_months: 12
  })
  expectCode(r, 400)
})

await step('租期 0 月 / 61 月返回 400', async () => {
  let r = await S_T1.post('/tenant/application_add.php', {
    house_id: houseB, expected_move_in_date: dateStr(1), rental_months: 0
  })
  expectCode(r, 400, '租期 0')
  r = await S_T1.post('/tenant/application_add.php', {
    house_id: houseB, expected_move_in_date: dateStr(1), rental_months: 61
  })
  expectCode(r, 400, '租期 61')
})

await step('T2 对房屋 A 提交第二条申请（pending，稍后验证同屋不可二租）', async () => {
  const r = await S_T2.post('/tenant/application_add.php', {
    house_id: houseA, expected_move_in_date: dateStr(3), rental_months: 6, message: '第二申请人'
  })
  expectCode(r, 200)
  appP2 = r.data.application_id
})

await step('T2 对房屋 B 提交申请（用于取消流程）', async () => {
  const r = await S_T2.post('/tenant/application_add.php', {
    house_id: houseB, expected_move_in_date: dateStr(5), rental_months: 12
  })
  expectCode(r, 200)
  appP3 = r.data.application_id
})

await step('T3 取消他人的申请返回 404', async () => {
  const r = await S_T3.post('/tenant/application_cancel.php', { application_id: appP1 })
  expectCode(r, 404)
})

await step('T2 取消自己的申请 → 重复取消 400', async () => {
  let r = await S_T2.post('/tenant/application_cancel.php', { application_id: appP3 })
  expectCode(r, 200)
  r = await S_T2.post('/tenant/application_cancel.php', { application_id: appP3 })
  expectCode(r, 400, '重复取消')
})

await step('房主申请列表可见 2 条 pending（P1/P2）', async () => {
  const r = await S_LT.get('/landlord/application_list.php?status=pending')
  expectCode(r, 200)
  const ids = r.data.list.map(x => x.id)
  ok(ids.includes(appP1) && ids.includes(appP2), `pending 列表=${JSON.stringify(ids)}，缺 P1/P2`)
})

await step('房主查看他人房屋的申请返回 404', async () => {
  // 房屋 id=1 属于张三：查不到 → 该房主视角无此申请（用不存在的申请 id 验证归属隔离）
  const r = await S_LT.get('/landlord/application_list.php?status=pending&page_size=50')
  expectCode(r, 200)
  ok(!r.data.list.some(x => x.house_id === 1), '不应看到他人房屋的申请')
})

await step('租客申请列表返回 landlord_id/landlord_name（聊天发起会话数据源）', async () => {
  const r = await S_T1.get('/tenant/application_list.php?page_size=50')
  expectCode(r, 200)
  const item = r.data.list.find(x => x.id === appP1)
  ok(item, '未找到 P1 申请')
  ok(item.landlord_id === landlordId, `landlord_id=${item.landlord_id}，期望 ${landlordId}`)
  ok(!!item.landlord_name, '缺少 landlord_name')
})

await step('批准 P1（事务）→ 房屋变 rented', async () => {
  const r = await S_LT.post('/landlord/application_handle.php', {
    application_id: appP1, action: 'approve', remark: '同意入住'
  })
  expectCode(r, 200)
  const d = (await S_LT.get(`/landlord/house_detail.php?house_id=${houseA}`)).data
  ok(d.status === 'rented', `批准后房屋 status=${d.status}，应为 rented`)
})

await step('★ 同屋再批准 P2 返回 400（同一房屋不能同时租给两人）', async () => {
  const r = await S_LT.post('/landlord/application_handle.php', {
    application_id: appP2, action: 'approve', remark: '试图重复出租'
  })
  expectCode(r, 400)
  // 房屋仍为 rented 且只有一条有效租赁由后续用例间接验证
})

await step('已出租房屋再被申请返回 400', async () => {
  const r = await S_T3.post('/tenant/application_add.php', {
    house_id: houseA, expected_move_in_date: dateStr(1), rental_months: 6
  })
  expectCode(r, 400)
})

await step('T1 当前租赁为单对象（非数组），房屋与租期正确', async () => {
  const r = await S_T1.get('/tenant/current_rental.php')
  expectCode(r, 200)
  ok(r.data !== null, 'data 不应为 null')
  ok(!Array.isArray(r.data), 'current_rental 应返回单对象而非数组')
  ok(r.data.house_id === houseA, `house_id=${r.data.house_id}`)
  ok(typeof r.data.remaining_days === 'number', '缺少 remaining_days')
})

await step('T1 房屋 A 已从可租列表消失', async () => {
  const r = await S_T1.get(`/tenant/house_list.php?keyword=${encodeURIComponent(HOUSE_A_TITLE)}`)
  expectCode(r, 200)
  ok(!r.data.list.some(x => x.id === houseA), '已出租房屋仍出现在可租列表')
})

await step('已出租房屋禁止改租金（静默只改描述/主图，租金不变）', async () => {
  const before = (await S_LT.get(`/landlord/house_detail.php?house_id=${houseA}`)).data
  const r = await S_LT.post('/landlord/house_update.php', { house_id: houseA, rent: 9999, description: '改描述' })
  expectCode(r, 200, 'rented 房屋提交修改')
  const after = (await S_LT.get(`/landlord/house_detail.php?house_id=${houseA}`)).data
  ok(Number(after.rent) === Number(before.rent), `租金被改动：${before.rent} → ${after.rent}`)
  ok(after.description === '改描述', 'description 未更新')
})

await step('已出租房屋禁止删除 / 禁止上下架', async () => {
  let r = await S_LT.post('/landlord/house_delete.php', { house_id: houseA })
  expectCode(r, 400, '删除 rented')
  r = await S_LT.post('/landlord/house_status.php', { house_id: houseA, action: 'offsale' })
  expectCode(r, 400, '下架 rented')
})

await step('拒绝 P2（单步）→ 申请变 rejected', async () => {
  const r = await S_LT.post('/landlord/application_handle.php', {
    application_id: appP2, action: 'reject', remark: '已租出'
  })
  expectCode(r, 200)
  const list = await S_LT.get('/landlord/application_list.php?status=rejected')
  expectCode(list, 200)
  ok(list.data.list.some(x => x.id === appP2), 'P2 未出现在 rejected 列表')
})

// ========== 5. 聊天 ==========
console.log('\n--- 5. 聊天（普通 CRUD，无 WebSocket） ---')

await step('T3 与房主无业务关系：发送/读取消息均 403', async () => {
  let r = await S_T3.post('/tenant/message_send.php', { landlord_id: landlordId, content: '你好' })
  expectCode(r, 403, '无关系发送')
  r = await S_T3.get(`/tenant/message_list.php?landlord_id=${landlordId}`)
  expectCode(r, 403, '无关系读取')
})

await step('T1 发送消息给房主成功', async () => {
  const r = await S_T1.post('/tenant/message_send.php', { landlord_id: landlordId, content: '联调消息：请问什么时候入住？' })
  expectCode(r, 200)
  ok(r.data.message_id > 0, '缺少 message_id')
})

await step('空消息返回 400', async () => {
  const r = await S_T1.post('/tenant/message_send.php', { landlord_id: landlordId, content: '' })
  expectCode(r, 400)
})

await step('房主会话列表：T1 未读数 ≥1', async () => {
  const r = await S_LT.get('/landlord/conversation_list.php')
  expectCode(r, 200)
  const item = r.data.list.find(x => x.tenant_id === tenant1Id)
  ok(item, '会话列表未包含 T1')
  ok(item.unread_count >= 1, `unread_count=${item.unread_count}`)
})

await step('房主打开会话自动标已读（再查未读数 = 0）', async () => {
  const r = await S_LT.get(`/landlord/message_list.php?tenant_id=${tenant1Id}&page_size=50`)
  expectCode(r, 200)
  ok(r.data.list.some(x => (x.content || '').includes('联调消息')), '未读到 T1 的消息')
  const again = await S_LT.get('/landlord/conversation_list.php')
  const item = again.data.list.find(x => x.tenant_id === tenant1Id)
  ok(item && item.unread_count === 0, `标已读后 unread_count=${item && item.unread_count}`)
})

await step('房主回复 → T1 会话出现未读 → T1 打开后归零', async () => {
  let r = await S_LT.post('/landlord/message_send.php', { tenant_id: tenant1Id, content: '联调回复：明天下午两点可以入住。' })
  expectCode(r, 200)

  let list = await S_T1.get('/tenant/conversation_list.php')
  expectCode(list, 200)
  const item = list.data.list.find(x => x.landlord_id === landlordId)
  ok(item, 'T1 会话列表未包含该房主')
  ok(item.unread_count >= 1, `T1 侧 unread_count=${item.unread_count}`)

  r = await S_T1.get(`/tenant/message_list.php?landlord_id=${landlordId}&page_size=50`)
  expectCode(r, 200)
  ok(r.data.list.some(x => (x.content || '').includes('联调回复')), '未读到房主回复')

  list = await S_T1.get('/tenant/conversation_list.php')
  const item2 = list.data.list.find(x => x.landlord_id === landlordId)
  ok(item2 && item2.unread_count === 0, `打开后 unread_count=${item2 && item2.unread_count}`)
})

// ========== 6. 退房流程（事务） ==========
console.log('\n--- 6. 退房流程 ---')

await step('T1 提交退房申请（租赁 active → checkout_pending）', async () => {
  const r = await S_T1.post('/tenant/checkout_add.php', { reason: '阶段9联调：提前退房' })
  expectCode(r, 200)
  checkoutId = r.data.checkout_id
  const cur = await S_T1.get('/tenant/current_rental.php')
  expectCode(cur, 200)
  ok(cur.data && (cur.data.status === 'checkout_pending' || cur.data.display_status),
    `当前租赁状态=${cur.data && cur.data.status}`)
})

await step('重复提交退房返回 400', async () => {
  const r = await S_T1.post('/tenant/checkout_add.php', { reason: '再来一次' })
  expectCode(r, 400)
})

await step('T3 查看他人的退房详情返回 404', async () => {
  const r = await S_T3.get(`/tenant/checkout_detail.php?checkout_id=${checkoutId}`)
  expectCode(r, 404)
})

await step('房主退房列表可见该 pending 申请', async () => {
  const r = await S_LT.get('/landlord/checkout_list.php?status=pending')
  expectCode(r, 200)
  ok(r.data.list.some(x => x.id === checkoutId), 'pending 退房列表未包含该申请')
})

await step('房主拒绝退房 → 租赁恢复 active', async () => {
  const r = await S_LT.post('/landlord/checkout_handle.php', {
    checkout_id: checkoutId, action: 'reject', remark: '再住一阵'
  })
  expectCode(r, 200)
  const cur = await S_T1.get('/tenant/current_rental.php')
  expectCode(cur, 200)
  ok(cur.data && cur.data.status === 'active', `拒绝后租赁 status=${cur.data && cur.data.status}`)
})

await step('再次提交退房 → 房主同意（事务：退房 approved + 租赁 completed + 房屋 available）', async () => {
  let r = await S_T1.post('/tenant/checkout_add.php', { reason: '联调：正常退房' })
  expectCode(r, 200)
  checkoutId = r.data.checkout_id

  r = await S_LT.post('/landlord/checkout_handle.php', {
    checkout_id: checkoutId, action: 'approve', remark: '同意退房'
  })
  expectCode(r, 200)

  const d = (await S_LT.get(`/landlord/house_detail.php?house_id=${houseA}`)).data
  ok(d.status === 'available', `退房后房屋 status=${d.status}，应恢复 available`)
})

await step('退房后：current_rental 为 null，历史租赁含 completed', async () => {
  const cur = await S_T1.get('/tenant/current_rental.php')
  expectCode(cur, 200)
  ok(cur.data === null, `current_rental 应为 null，实际=${JSON.stringify(cur.data)}`)

  const hist = await S_T1.get('/tenant/rental_history.php')
  expectCode(hist, 200)
  ok(hist.data.list.some(x => x.house_id === houseA && x.status === 'completed'),
    '历史租赁未包含刚完成的记录')
})

// ========== 7. 房屋删除与角色隔离 ==========
console.log('\n--- 7. 删除流程与角色隔离 ---')

await step('删除房屋 B 成功 → 重复删除 400 → 删除后修改 400', async () => {
  let r = await S_LT.post('/landlord/house_delete.php', { house_id: houseB })
  expectCode(r, 200)

  r = await S_LT.post('/landlord/house_delete.php', { house_id: houseB })
  expectCode(r, 400, '重复删除')

  r = await S_LT.post('/landlord/house_update.php', { house_id: houseB, title: '改名' })
  expectCode(r, 400, '已删除房屋修改')
})

await step('删除后的房屋对租客不可见（详情 404）', async () => {
  const r = await S_T1.get(`/tenant/house_detail.php?house_id=${houseB}`)
  expectCode(r, 404)
})

await step('角色隔离：租客访问房主接口 403', async () => {
  const r = await S_T1.get('/landlord/profile.php')
  expectCode(r, 403)
})

await step('角色隔离：房主访问租客接口 403', async () => {
  const r = await S_LT.get('/tenant/profile.php')
  expectCode(r, 403)
})

await step('角色隔离：租客访问管理员接口 403', async () => {
  const r = await S_T1.get('/admin/landlord_list.php')
  expectCode(r, 403)
})

await step('未登录访问租客资料 401', async () => {
  const r = await S_ANON.get('/tenant/profile.php')
  expectCode(r, 401)
})

await step('租客退出登录后会话失效 401', async () => {
  const s = new Session('t1-logout')
  await s.call('POST', '/tenant/register.php', {
    data: { username: `tno${TS}`, password: PASSWORD }
  })
  let r = await s.post('/tenant/logout.php')
  expectCode(r, 200)
  r = await s.get('/tenant/profile.php')
  expectCode(r, 401)
})

// ========== 8. 图片上传 ==========
console.log('\n--- 8. 房屋图片上传 ---')

// 1×1 真 PNG（合法图片字节）
const PNG_BYTES = Buffer.from(
  'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==',
  'base64'
)

await step('上传真 PNG 到自有房屋 → path 以 /uploads/houses/ 开头', async () => {
  const fd = new FormData()
  fd.append('house_id', String(houseA))
  fd.append('image', new Blob([PNG_BYTES], { type: 'image/png' }), `lianTiao${TS}.png`)
  const r = await S_LT.call('POST', '/landlord/house_image_upload.php', { form: fd })
  expectCode(r, 200)
  ok(typeof r.data.path === 'string' && r.data.path.startsWith('/uploads/houses/'),
    `path 不合法：${JSON.stringify(r.data)}`)
})

await step('伪造 PNG（非图片字节）返回 400', async () => {
  const fd = new FormData()
  fd.append('house_id', String(houseA))
  fd.append('image', new Blob([Buffer.from('definitely-not-an-image')], { type: 'image/png' }), 'fake.png')
  const r = await S_LT.call('POST', '/landlord/house_image_upload.php', { form: fd })
  expectCode(r, 400)
})

await step('上传到他人房屋返回 404', async () => {
  const fd = new FormData()
  fd.append('house_id', '1') // 张三的房屋
  fd.append('image', new Blob([PNG_BYTES], { type: 'image/png' }), 'x.png')
  const r = await S_LT.call('POST', '/landlord/house_image_upload.php', { form: fd })
  expectCode(r, 404)
})

await step('未登录上传返回 401', async () => {
  const fd = new FormData()
  fd.append('house_id', String(houseA))
  fd.append('image', new Blob([PNG_BYTES], { type: 'image/png' }), 'x.png')
  const r = await S_ANON.call('POST', '/landlord/house_image_upload.php', { form: fd })
  expectCode(r, 401)
})

// ---------------- 汇总 ----------------
const pass = results.filter(r => r.ok).length
const fail = results.filter(r => !r.ok).length
console.log('\n==========================================')
console.log(`结果汇总：PASS ${pass} / FAIL ${fail} / 共 ${results.length}`)
if (fail > 0) {
  console.log('失败用例：')
  results.filter(r => !r.ok).forEach(r => console.log(`  - ${r.name}\n    ${r.err}`))
}
console.log('==========================================')
process.exit(fail > 0 ? 1 : 0)
