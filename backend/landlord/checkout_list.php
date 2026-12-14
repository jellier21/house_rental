<?php
/**
 * 房主查看退房申请列表（自己房屋的租赁产生的退房申请）
 *
 * GET /backend/landlord/checkout_list.php
 * 参数：status(可选，pending/approved/rejected/cancelled/空=全部)、page、page_size
 */

require_once __DIR__ . '/../common/init.php';

$landlordId = Auth::requireLogin('landlord');

// 通过租赁记录关联到当前房主
$where = ' WHERE r.landlord_id = ? ';
$params = array($landlordId);

$status = get('status');
$allowStatus = array('pending', 'approved', 'rejected', 'cancelled');
if (in_array($status, $allowStatus, true)) {
    $where .= ' AND co.status = ? ';
    $params[] = $status;
}

$pageInfo = paginate();
$offset = $pageInfo['offset'];
$page = $pageInfo['page'];
$pageSize = $pageInfo['page_size'];

$db = Database::getInstance();

$total = (int)$db->fetchOne(
    'SELECT COUNT(*) AS cnt FROM checkout_applications co
     JOIN rental_records r ON r.id = co.rental_record_id'
    . $where,
    $params
)['cnt'];

$list = $db->fetchAll(
    'SELECT co.id, co.rental_record_id, co.tenant_id,
            t.name AS tenant_name, t.phone AS tenant_phone,
            h.title AS house_title,
            r.start_date, r.end_date,
            co.reason, co.status, co.landlord_remark, co.created_at
     FROM checkout_applications co
     JOIN rental_records r ON r.id = co.rental_record_id
     JOIN houses h ON h.id = r.house_id
     JOIN tenants t ON t.id = co.tenant_id'
    . $where . ' ORDER BY co.id DESC LIMIT ' . (int)$offset . ', ' . (int)$pageSize,
    $params
);

Response::success(pageResult($total, $list, $page, $pageSize));