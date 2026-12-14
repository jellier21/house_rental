# 前端 API 模块

所有接口请求统一使用 `./http.js` 封装的 axios 实例，禁止在组件中直接发起请求、禁止在组件中硬编码后端地址。

接口封装文件规划（后续阶段按后端 `docs/API_DOCUMENTATION.md` 逐一建立）：

- `admin.js`：管理员端接口
- `landlord.js`：房主端接口
- `tenant.js`：租客端接口

请求体统一采用 `application/x-www-form-urlencoded`（贴近教材 $_POST），图片上传使用 `multipart/form-data`。