<?php
/**
 * 房主个人资料
 * 教材第7章 7.3.5 查询单行数据
 *
 * GET /backend/landlord/profile.php
 * 成功：{"code":200,"message":"操作成功","data":{房主资料，不含密码/盐}}
 */

require_once __DIR__ . '/../common/init.php';

// 强制房主登录，返回 landlord_id（Session 中的，不信任前端）
$landlordId = Auth::requireLogin('landlord');

$landlord = Database::getInstance()->fetchOne(
    'SELECT id, username, name, phone, email, status, created_at FROM landlords WHERE id = ?',
    array($landlordId)
);

if ($landlord === null) {
    Response::error(CODE_NOT_FOUND, '账号不存在');
}

Response::success($landlord);