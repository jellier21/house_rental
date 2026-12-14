<?php
/**
 * 房主修改房屋信息
 * 教材第7章 7.4.5 数据修改
 *
 * POST /backend/landlord/house_update.php
 * 参数：house_id(必填), title, city, address, area, room_type, rent, deposit, description, main_image
 * 成功：{"code":200,"message":"修改成功","data":null}
 */

require_once __DIR__ . '/../common/init.php';

$landlordId = Auth::requireLogin('landlord');
$houseId = (int)post('house_id', 0);
if ($houseId <= 0) {
    Response::error(CODE_PARAM_ERROR, '参数不正确');
}

$title = post('title');
$city = post('city');
$address = post('address');
$roomType = post('room_type');
$rent = (float)post('rent', -1);
$deposit = (float)post('deposit', -1);
$area = (float)post('area', -1);
$description = post('description');
$mainImage = post('main_image');

if (strlen($title) > 100 || strlen($address) > 255 || strlen($roomType) > 30) {
    Response::error(CODE_PARAM_ERROR, '标题/地址/户型过长');
}
// 数值校验（-1 表示不修改）
if (($rent >= 0 && $rent > 99999999) || ($deposit >= 0 && $deposit > 99999999)) {
    Response::error(CODE_PARAM_ERROR, '租金/押金超出允许范围');
}
if ($area >= 0 && $area > 9999) {
    Response::error(CODE_PARAM_ERROR, '面积超出允许范围');
}
// 主图地址只能使用本系统上传接口生成的路径，禁止前端传入任意字符串
if ($mainImage !== '' && strpos($mainImage, '/uploads/houses/') !== 0) {
    Response::error(CODE_PARAM_ERROR, '主图地址不正确');
}

$db = Database::getInstance();

// 校验归属：只能改自己的房屋
$house = $db->fetchOne(
    'SELECT id, status FROM houses WHERE id = ? AND landlord_id = ?',
    array($houseId, $landlordId)
);
if ($house === null) {
    Response::error(CODE_NOT_FOUND, '房屋不存在');
}
// 已逻辑删除的房屋不可修改
if ($house['status'] === 'deleted') {
    Response::error(CODE_PARAM_ERROR, '该房屋已删除，不能修改');
}

// 已出租房屋（rented，含退房处理中）只允许修改描述与主图，
// 防止修改租金等关键字段绕过租赁记录快照（房屋状态在退房批准前始终为 rented）
if ($house['status'] === 'rented') {
    $db->execute(
        'UPDATE houses SET description = ?, main_image = IF(? = \'\', main_image, ?), updated_at = NOW()
         WHERE id = ? AND landlord_id = ?',
        array($description !== '' ? $description : null, $mainImage, $mainImage !== '' ? $mainImage : null, $houseId, $landlordId)
    );
    Response::success(null, '修改成功');
}

// 非出租状态：允许修改全部字段（rent/area/deposit 用 -1 表示不修改）
$setParts = array();
$params = array();

$fields = array(
    'title' => $title,
    'city' => $city,
    'address' => $address,
    'room_type' => $roomType,
);
foreach ($fields as $col => $val) {
    if ($val !== '') {
        $setParts[] = $col . ' = ?';
        $params[] = $val;
    }
}
$numFields = array('rent' => $rent, 'deposit' => $deposit, 'area' => $area);
foreach ($numFields as $col => $val) {
    if ($val >= 0) {
        $setParts[] = $col . ' = ?';
        $params[] = $val;
    }
}
if ($description !== '') {
    $setParts[] = 'description = ?';
    $params[] = $description;
}
if ($mainImage !== '') {
    $setParts[] = 'main_image = ?';
    $params[] = $mainImage;
}

if (empty($setParts)) {
    Response::error(CODE_PARAM_ERROR, '没有需要修改的内容');
}

$setParts[] = 'updated_at = NOW()';
$params[] = $houseId;
$params[] = $landlordId;

$db->execute(
    'UPDATE houses SET ' . implode(', ', $setParts) . ' WHERE id = ? AND landlord_id = ?',
    $params
);

Response::success(null, '修改成功');