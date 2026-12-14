# HouseSystem 房屋信息租赁发布系统

基于 **Vue 3 + Vite** 与 **原生 PHP + MySQL** 的前后端分离房屋租赁管理系统，支持 **管理员、房主、租客** 三角色协同，涵盖房源发布与图片上传、在线租房申请与事务审批、租赁周期跟踪、退房结算以及房主/租客实时消息沟通。

---

## 技术栈

| 层级 | 技术选型 | 说明 |
| --- | --- | --- |
| 前端框架 | Vue 3 + Vue Router 4 + Axios | 角色路由守卫、统一响应拦截与 `withCredentials` 会话保持 |
| 前端构建 | Vite 7 | 开发环境端口 `5173`，内置 `/backend` 与 `/uploads` 反向代理 |
| 后端服务 | 原生 PHP + MySQLi | 单例数据库连接、预处理防 SQL 注入、事务与 `FOR UPDATE` 行锁 |
| 鉴权机制 | PHP Session (`HOUSERENTAL_SESSID`) | 会话有效期 24 小时，`HttpOnly` + `SameSite=Lax`，密码采用 `MD5(8位随机盐 + 明文)` |
| 数据库 | MySQL 8.x (`house_rental`) | `utf8mb4` 字符集，`InnoDB` 引擎，共 8 张业务表 |
| 接口测试 | Node.js 原生测试脚本 (`tests/test_api.mjs`) | 覆盖三角色登录、事务并发防护、越权校验（401/403/404）等 |

---

## 目录结构

```text
HouseSystem/
├── backend/                     # PHP 后端（小皮站点根目录需指向此处）
│   ├── index.php                # 健康检查接口（GET /index.php）
│   ├── nginx.htaccess           # Nginx 伪静态配置（当前为空，直接按 .php 路径访问）
│   ├── config/
│   │   ├── config.php           # 全局配置：UTF-8、CORS 白名单、Session、常量定义
│   │   ├── database.php         # 数据库连接配置模板
│   │   └── database.local.php   # 本机真实数据库配置（优先读取，已忽略入库）
│   ├── common/                  # 公共类：Database / Auth / Response / Functions / init
│   ├── admin/                   # 管理员端接口（7 个）
│   ├── landlord/                # 房主端接口（19 个）
│   ├── tenant/                  # 租客端接口（17 个）
│   └── uploads/houses/          # 房屋主图上传目录（上限 2MB）
├── database/
│   └── house_rental.sql         # 建库建表脚本与默认管理员初始数据
├── frontend/                    # Vue 3 前端工程
│   ├── vite.config.js           # Vite 配置（代理 /backend 与 /uploads 至 housesystem.top）
│   ├── package.json
│   └── src/
│       ├── api/                 # Axios 实例与三角色接口封装
│       ├── components/          # 公共组件（聊天面板、分页、状态徽章）
│       ├── router/              # 路由与角色权限守卫
│       ├── stores/              # 前端登录态管理
│       └── views/               # 统一首页与三角色页面视图
└── tests/
    └── test_api.mjs             # 后端全流程 HTTP 回归测试脚本
```

---

## 快速启动指南（小皮 phpStudy + Vite）

### 1. 导入数据库

1. 本地启动 MySQL 。
2. 执行 `database/house_rental.sql`，脚本会自动创建 `house_rental` 数据库、8 张数据表，并初始化默认管理员账号：
   - **管理员账号**：`admin`
   - **初始密码**：`admin123`
3. 检查并修改 `backend/config/database.local.php`（系统优先读取该文件，不存在时才回退到 `database.php`），确认与本机小皮 MySQL 的端口、用户名、密码一致：

```php
return array(
    "host"     => "127.0.0.1",
    "port"     => "3306",
    "dbname"   => "house_rental",
    "username" => "root",
    "password" => "123456",
    "charset"  => "utf8mb4"
);
```

### 2. 配置小皮后端站点（`housesystem.top`）

1. 在小皮中启动 **Nginx（或 Apache）** 与 **PHP**（建议 PHP 7.4+ / 8.x，确保已开启 `mysqli` 扩展）。
2. 在小皮「网站」中创建站点：
   - **域名**：`housesystem.top`
   - **根目录**：必须指向 `E:\Aaa_Project\HouseSystem\backend`（**不要**指向外层 `HouseSystem` 目录，否则 `/landlord/...` 与 `/uploads/...` 路径会 404）。
   - **同步 hosts**：确认 `127.0.0.1 housesystem.top` 已写入系统 `hosts` 文件。
3. 验证后端服务：浏览器访问 `http://housesystem.top/index.php`，返回 `code: 200` 的 JSON 响应即表示站点配置成功。

> 说明：`backend/index.php` 健康检查中包含占位符检测逻辑，当 `database.local.php` 仍使用 `127.0.0.1` / `root` / `house_rental` 等默认字段时，健康检查会提示 `database: "not_configured"`，这不影响各业务接口通过 `Database::getInstance()` 正常连接数据库。

### 3. 启动前端开发服务器

进入 `frontend` 目录，安装依赖并启动 Vite：

```bash
cd frontend
npm install   # 若已有 node_modules 可跳过
npm run dev
```

启动后在浏览器访问：`http://localhost:5173`

> **跨域与代理说明**：
>
> - `frontend/vite.config.js` 已配置本地开发代理：前端请求 `/backend/*` 会自动转发到 `http://housesystem.top/*`（并剥离 `/backend` 前缀），图片请求 `/uploads/*` 会转发到 `http://housesystem.top/uploads/*`。
> - `backend/config/config.php` 已将 `http://localhost:5173`、`http://127.0.0.1:5173`、`http://localhost:8081`、`http://127.0.0.1:8081` 列入 CORS 白名单并允许携带 Cookie。

---

## 核心功能介绍

### 公共入口与权限体系

- **统一登录与注册（`Home.vue`）**：支持在首页切换管理员、房主、租客三种身份登录，并支持租客在线注册（注册成功后自动写入 Session 登录）。
- **严格角色隔离**：所有业务接口均通过 `Auth::requireLogin($role)` 校验身份与 Session 状态，未登录返回 `401`，跨角色访问返回 `403`。

### 管理员端（`/admin`）

管理员登录后默认进入房主管理列表，核心功能包括：
- **房主列表查询**：支持按关键词搜索、按账号状态（启用/禁用）筛选及分页浏览。
- **房主详情统计**：查看房主基础资料及名下房源总数、当前有效租赁数统计。
- **房主账号维护**：新增房主账号、编辑房主资料与重置密码、启用或禁用房主账号。

### 房主端（`/landlord`）

- **个人中心**：查看个人资料、更新联系方式与修改登录密码。
- **房源管理**：
  - 发布房源（标题、城市、详细地址、户型、面积、月租金、押金、房屋描述）。
  - 查看名下房源列表（支持按 `available` 可租、`rented` 已出租、`offline` 已下架筛选与关键词搜索）及房源详情。
  - 编辑房源信息（已出租房源受保护，仅允许修改描述和主图）、控制上架/下架、逻辑删除未出租房源。
  - 上传/替换房屋主图（`multipart/form-data`，限制 2MB 以内，存储于 `backend/uploads/houses/`）。
- **租房申请审批**：查看租客提交的租房申请，支持拒绝或批准。批准申请时通过 **数据库事务 + 行锁（`FOR UPDATE`）** 防止同一房屋并发重复出租，自动生成租赁记录并把房屋置为 `rented`。
- **租赁台账**：按状态分类查看名下租赁记录（租赁中 `active`、即将到期 `expiring`、已到期 `expired`、退房处理中 `checkout_pending`、已完成 `completed`）。
- **退房审批**：审核租客提交的退房申请，批准时通过数据库事务将租赁记录标记为 `completed`，并将房屋恢复为 `available` 可租状态。
- **在线沟通**：查看与租客的会话列表及未读消息状态，进入会话自动将对方消息标为已读并支持发送消息。

### 租客端（`/tenant`）

- **个人中心**：支持注册、登录、退出、修改个人资料与登录密码。
- **房源浏览（公开）**：无需登录即可按关键词搜索并分页浏览可租房源列表，查看房屋详情及房主姓名、联系电话。
- **租房申请**：对可租房源提交申请（选择期望入住日期、租期 `1~60` 个月及申请说明），查看申请进度，或取消尚处于待处理（`pending`）状态的申请。
- **我的租赁与退房**：
  - 查看当前有效租赁合同详情（含剩余天数 `remaining_days` 与动态展示状态）。
  - 查看历史已完成租赁记录。
  - 对当前租赁发起退房申请（填写退房原因）并追踪退房审核详情。
- **在线沟通**：与房主进行一对一消息沟通（后端校验双方业务关联关系，防止越权发送消息）。

---

## 数据库表概览

| 表名 | 说明 |
| --- | --- |
| `admins` | 管理员账号表 |
| `landlords` | 房主账号与资料表 |
| `tenants` | 租客账号与资料表 |
| `houses` | 房源信息表（含状态、租金、押金、主图路径） |
| `rental_applications` | 租房申请表（记录期望入住日期、租期与审批备注） |
| `rental_records` | 租赁记录表（保存租金/押金快照与起止日期） |
| `checkout_applications` | 退房申请表（关联租赁记录与退房原因） |
| `chat_messages` | 房主与租客聊天消息表（含已读状态与已读时间） |
