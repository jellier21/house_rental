<?php
/**
 * 租客查看历史租赁
 * 教材第7章 7.4.3 分页
 *
 * GET /backend/tenant/rental_history.php?page=&page_size=
 * 安全：只返回当前登录租客自己的历史租赁
 *
 * "历史租赁"定义：
 *   - 已完成退房（status=completed，租期真正结束）的租约。
 *   - 已到期但仍占用中（status=active，end_date 已过）的租约不属于历史，
 *     仍由 current_rental.php 返回并显示"已到期"，提示租客及时提交退房；
 *     从而 current_rental 与 rental_history 数据不重叠，规则清晰。
 */
require_once __DIR__ . '/../common/init.php';

$tenantId = Auth::requireLogin('tenant');

// 历史租赁 = 已完成退房的租约（completed）
$where = ' WHERE r.tenant_id = ? AND r.status = ? ';
$params = array($tenantId, 'completed');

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
    'SELECT r.id, r.house_id, h.title AS house_title, h.city, h.address,
            l.name AS landlord_name,
            r.start_date, r.end_date, r.rent_amount, r.deposit_amount, r.status,
            DATEDIFF(r.end_date, CURDATE()) AS remaining_days,
            CASE
                WHEN r.status = \'completed\' THEN \'已完成\'
                ELSE \'已到期\'
            END AS display_status
     FROM rental_records r
     JOIN houses h ON h.id = r.house_id
     JOIN landlords l ON l.id = r.landlord_id'
    . $where . ' ORDER BY r.id DESC LIMIT ' . (int)$offset . ', ' . (int)$pageSize,
    $params
);

Response::success(pageResult($total, $list, $page, $pageSize));