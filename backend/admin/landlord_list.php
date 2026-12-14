<?php
/**
 * 房主列表（管理员）
 * 教材第7章 7.4.2 数据搜索 + 7.4.3 数据分页（LIMIT 物理分页）
 *
 * GET /backend/admin/landlord_list.php
 * 参数：keyword（可选，用户名/姓名模糊搜索）、status（可选，1启用/0禁用）、
 *       page（默认1）、page_size（默认10，上限50）
 * 成功：{"code":200,"message":"操作成功","data":{"list":[...],"total":..,"page":..,"page_size":..}}
 */

require_once __DIR__ . '/../common/init.php';

// 角色鉴权：必须管理员登录
$adminId = Auth::requireLogin('admin');

// 构造查询条件（值全部来自白名单校验 / 预处理绑定，杜绝拼接注入）
$where = ' WHERE 1=1 ';
$params = array();

$keyword = get('keyword');
if ($keyword !== '') {
    // LIKE 模糊搜索（教材 7.4.2），keyword 作为参数绑定
    $where .= ' AND (username LIKE ? OR name LIKE ? OR phone LIKE ?) ';
    $like = '%' . $keyword . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$status = get('status');
if ($status === '0' || $status === '1') {
    $where .= ' AND status = ? ';
    $params[] = (int)$status;
}

// 分页参数
$pageInfo = paginate();
$offset = $pageInfo['offset'];
$page = $pageInfo['page'];
$pageSize = $pageInfo['page_size'];

// 查询总条数
$total = (int)Database::getInstance()->fetchOne(
    'SELECT COUNT(*) AS cnt FROM landlords' . $where,
    $params
)['cnt'];

// 查询当前页数据
$list = Database::getInstance()->fetchAll(
    'SELECT id, username, name, phone, email, status, created_at
     FROM landlords' . $where . ' ORDER BY id DESC LIMIT ' . (int)$offset . ', ' . (int)$pageSize,
    $params
);

// 不返回密码、盐字段
Response::success(pageResult($total, $list, $page, $pageSize));