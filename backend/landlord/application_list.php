<?php
/**
 * 房主查看自己房屋的租房申请列表
 * 教材第7章 7.4.3 分页
 *
 * GET /backend/landlord/application_list.php
 * 参数：status(可选，pending/approved/rejected/cancelled/空=全部)、page、page_size
 * 安全：只能看到自己名下房屋的申请（JOIN houses ON landlord_id = 当前房主）
 */

require_once __DIR__ . '/../common/init.php';

$landlordId = Auth::requireLogin('landlord');

$where = ' WHERE h.landlord_id = ? ';
$params = array($landlordId);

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
    'SELECT COUNT(*) AS cnt FROM rental_applications a
     JOIN houses h ON h.id = a.house_id'
    . $where,
    $params
)['cnt'];

$list = $db->fetchAll(
    'SELECT a.id, a.house_id, h.title AS house_title, a.tenant_id,
            t.name AS tenant_name, t.phone AS tenant_phone,
            a.expected_move_in_date, a.rental_months, a.message, a.status,
            a.created_at, a.landlord_remark
     FROM rental_applications a
     JOIN houses h ON h.id = a.house_id
     JOIN tenants t ON t.id = a.tenant_id'
    . $where . ' ORDER BY a.id DESC LIMIT ' . (int)$offset . ', ' . (int)$pageSize,
    $params
);

Response::success(pageResult($total, $list, $page, $pageSize));