<?php
/**
 * 房主的房屋列表
 * 教材第7章 7.4.2 搜索 + 7.4.3 分页
 *
 * GET /backend/landlord/house_list.php
 * 参数：status(可选，available/rented/offline)、keyword(可选，标题搜索)、page、page_size
 * 安全：必须限定当前 Session 房主的房屋，不信任前端 landlord_id
 */

require_once __DIR__ . '/../common/init.php';

$landlordId = Auth::requireLogin('landlord');

$where = ' WHERE landlord_id = ? AND status <> ? ';
$params = array($landlordId, 'deleted');

$status = get('status');
$allowStatus = array('available', 'rented', 'offline');
if (in_array($status, $allowStatus, true)) {
    $where .= ' AND status = ? ';
    $params[] = $status;
}

$keyword = get('keyword');
if ($keyword !== '') {
    $where .= ' AND title LIKE ? ';
    $params[] = '%' . $keyword . '%';
}

$pageInfo = paginate();
$offset = $pageInfo['offset'];
$page = $pageInfo['page'];
$pageSize = $pageInfo['page_size'];

// 总条数
$total = (int)Database::getInstance()->fetchOne(
    'SELECT COUNT(*) AS cnt FROM houses' . $where . '',
    $params
)['cnt'];

// 当前页（不含 deleted）
$list = Database::getInstance()->fetchAll(
    'SELECT id, title, city, address, area, room_type, rent, deposit, description,
            main_image, status, created_at
     FROM houses' . $where . ' ORDER BY id DESC LIMIT ' . (int)$offset . ', ' . (int)$pageSize,
    $params
);

Response::success(pageResult($total, $list, $page, $pageSize));