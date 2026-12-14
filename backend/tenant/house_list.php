<?php
/**
 * 租客浏览可租房源
 * 教材第7章 7.4.2 搜索 + 7.4.3 分页
 *
 * GET /backend/tenant/house_list.php
 * 参数：keyword(可选，标题/城市/地址模糊搜索)、page、page_size
 * 安全：租客只能看到 available 状态的房屋；rented(已出租)/offline(下架)/deleted(删除)均不可见
 * 成功：{"code":200,"message":"操作成功","data":{"list":[...],"total":..,"page":..,"page_size":..}}
 */

require_once __DIR__ . '/../common/init.php';

// 浏览接口无需登录（访客可看，注册登录后可申请）

$where = ' WHERE status = ? ';
$params = array('available');

$keyword = get('keyword');
if ($keyword !== '') {
    // LIKE 模糊搜索（教材 7.4.2），keyword 作为参数绑定
    $where .= ' AND (title LIKE ? OR city LIKE ? OR address LIKE ?) ';
    $like = '%' . $keyword . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$pageInfo = paginate();
$offset = $pageInfo['offset'];
$page = $pageInfo['page'];
$pageSize = $pageInfo['page_size'];

$db = Database::getInstance();

// 总条数
$total = (int)$db->fetchOne(
    'SELECT COUNT(*) AS cnt FROM houses' . $where,
    $params
)['cnt'];

// 当前页（只返回租客关心的公开字段，不含房主内部信息）
$list = $db->fetchAll(
    'SELECT id, title, city, address, area, room_type, rent, deposit, description,
            main_image, created_at
     FROM houses' . $where . ' ORDER BY id DESC LIMIT ' . (int)$offset . ', ' . (int)$pageSize,
    $params
);

Response::success(pageResult($total, $list, $page, $pageSize));