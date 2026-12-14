<?php
/**
 * 房主查看自己房屋的租赁记录列表
 * 支持筛选：全部 / 当前租客(active) / 即将到期 / 已到期 / 退房处理中 / 已完成
 * 到期状态动态计算（决策：end_date < 今天 视为已到期），不持久化
 *
 * GET /backend/landlord/rental_list.php
 * 参数：type(可选：active|expiring|expired|checkout_pending|completed|空=全部)、page、page_size
 * 成功：data.list 含剩余天数 remaining_days
 */

require_once __DIR__ . '/../common/init.php';

$landlordId = Auth::requireLogin('landlord');

$where = ' WHERE r.landlord_id = ? ';
$params = array($landlordId);

$type = get('type');
switch ($type) {
    case 'active':
        // 当前租赁中（未到期且有效）
        $where .= ' AND r.status = ? AND r.end_date >= CURDATE() ';
        $params[] = 'active';
        break;
    case 'expiring':
        // 即将到期：剩余 30 天以内（含）且未到期
        $where .= ' AND r.status = ? AND r.end_date >= CURDATE() AND DATEDIFF(r.end_date, CURDATE()) <= 30 ';
        $params[] = 'active';
        break;
    case 'expired':
        // 已到期：end_date < 今天 且尚未完成（动态计算）
        $where .= " AND r.status IN (?, ?) AND r.end_date < CURDATE() ";
        $params[] = 'active';
        $params[] = 'checkout_pending';
        break;
    case 'checkout_pending':
        $where .= ' AND r.status = ? ';
        $params[] = 'checkout_pending';
        break;
    case 'completed':
        $where .= ' AND r.status = ? ';
        $params[] = 'completed';
        break;
    default:
        break;
}

$pageInfo = paginate();
$offset = $pageInfo['offset'];
$page = $pageInfo['page'];
$pageSize = $pageInfo['page_size'];

$db = Database::getInstance();

$total = (int)$db->fetchOne(
    'SELECT COUNT(*) AS cnt FROM rental_records r' . $where,
    $params
)['cnt'];

$list = $db->fetchAll(
    'SELECT r.id, r.house_id, h.title AS house_title, h.address AS house_address,
            r.tenant_id, t.name AS tenant_name, t.phone AS tenant_phone,
            r.start_date, r.end_date, r.rent_amount, r.deposit_amount, r.status,
            DATEDIFF(r.end_date, CURDATE()) AS remaining_days,
            CASE
                WHEN r.status = \'completed\' THEN \'已完成\'
                WHEN r.status = \'checkout_pending\' THEN \'退房处理中\'
                WHEN r.end_date < CURDATE() THEN \'已到期\'
                WHEN DATEDIFF(r.end_date, CURDATE()) <= 30 THEN \'即将到期\'
                ELSE \'租赁中\'
            END AS display_status
     FROM rental_records r
     JOIN houses h ON h.id = r.house_id
     JOIN tenants t ON t.id = r.tenant_id'
    . $where . ' ORDER BY r.id DESC LIMIT ' . (int)$offset . ', ' . (int)$pageSize,
    $params
);

Response::success(pageResult($total, $list, $page, $pageSize));