<?php
/**
 * 租客个人资料
 * 教材第7章 7.3.5 查询单行数据
 *
 * GET /backend/tenant/profile.php
 * 成功：{"code":200,"message":"操作成功","data":{租客资料，不含密码/盐}}
 */

require_once __DIR__ . '/../common/init.php';

// 强制租客登录，返回 tenant_id（Session 中的，不信任前端）
$tenantId = Auth::requireLogin('tenant');

$tenant = Database::getInstance()->fetchOne(
    'SELECT id, username, name, phone, email, status, created_at FROM tenants WHERE id = ?',
    array($tenantId)
);

if ($tenant === null) {
    Response::error(CODE_NOT_FOUND, '账号不存在');
}

Response::success($tenant);