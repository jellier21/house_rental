<?php
/**
 * 租客查看自己的租房申请列表
 * 教材第7章 7.4.3 分页
 *
 * GET /backend/tenant/application_list.php
 * 参数：status(可选，pending/approved/rejected/cancelled/空=全部)、page、page_size
 * 安全：只显示当前登录租客自己的申请（WHERE tenant_id = Session 值）
 */

require_once __DIR__ . '/../common/init.php';

$tenantId = Auth::requireLogin('tenant');

$where = ' WHERE a.tenant_id = ? ';
$params = array($tenantId);

$status = get('status');
$allowStatus = array('pending', 'approved', 'rejected', 'cancelled');
if (in_array($status, $allowStatus, true)) {
    $where .= ' AND a.status = ? ';
    $params[] = $status;
}

$pageInfo = paginate();
$offset = $pageInfo['offset'];
$page = $pageInfo['page'];
$pageSize = $pageInfo['page_size'];

$db = Database::getInstance();

$total = (int)$db->fetchOne(
    'SELECT COUNT(*) AS cnt FROM rental_applications a' . $where,
    $params
)['cnt'];

$list = $db->fetchAll(
    'SELECT a.id, a.house_id, h.title AS house_title, h.city, h.address,
            h.landlord_id, l.name AS landlord_name,
            a.expected_move_in_date, a.rental_months, a.message, a.status,
            a.landlord_remark, a.created_at, a.handled_at
     FROM rental_applications a
     JOIN houses h ON h.id = a.house_id
     JOIN landlords l ON l.id = h.landlord_id'
    . $where . ' ORDER BY a.id DESC LIMIT ' . (int)$offset . ', ' . (int)$pageSize,
    $params
);

Response::success(pageResult($total, $list, $page, $pageSize));