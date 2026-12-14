<?php
/**
 * 房主发布房屋
 * 教材第7章 7.4.4 数据添加
 *
 * POST /backend/landlord/house_add.php
 * 参数：title, city, address, area, room_type, rent, deposit, description(可选), main_image(可选)
 * 成功：{"code":200,"message":"发布成功","data":{house_id}}
 */

require_once __DIR__ . '/../common/init.php';

$landlordId = Auth::requireLogin('landlord');

// 必填校验（checkRequired 使用 post 取值，本接口为 POST）
$missing = checkRequired(array('title', 'city', 'address', 'room_type', 'rent'));
if ($missing !== '') {
    Response::error(CODE_PARAM_ERROR, '必填参数不能为空：' . $missing);
}

$title = post('title');
$city = post('city');
$address = post('address');
$roomType = post('room_type');
$rent = (float)post('rent', 0);
$deposit = (float)post('deposit', 0);
$area = (float)post('area', 0);
$description = post('description');
$mainImage = post('main_image');

// strlen 按字节计数，配合 utf8mb4（中文一个字符 3 字节）；足够本次校验
if (strlen($title) > 100 || strlen($address) > 255 || strlen($roomType) > 30) {
    Response::error(CODE_PARAM_ERROR, '标题/地址/户型过长');
}
if ($rent < 0 || $rent > 99999999 || $deposit < 0 || $deposit > 99999999) {
    Response::error(CODE_PARAM_ERROR, '租金/押金超出允许范围');
}
if ($area < 0 || $area > 9999) {
    Response::error(CODE_PARAM_ERROR, '面积超出允许范围');
}
// 主图地址只能使用本系统上传接口生成的路径，禁止前端传入任意字符串
if ($mainImage !== '' && strpos($mainImage, '/uploads/houses/') !== 0) {
    Response::error(CODE_PARAM_ERROR, '主图地址不正确');
}

$affected = Database::getInstance()->execute(
    'INSERT INTO houses
        (landlord_id, title, city, address, area, room_type, rent, deposit, description, main_image, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
    array(
        $landlordId,
        $title,
        $city,
        $address,
        $area,
        $roomType,
        $rent,
        $deposit,
        $description !== '' ? $description : null,
        $mainImage !== '' ? $mainImage : null,
        'available'  // 新发布房屋默认可租
    )
);

if ($affected <= 0) {
    Response::error(CODE_SERVER_ERROR, '发布失败，请稍后重试');
}

Response::success(array('house_id' => (int)Database::getInstance()->insertId()), '发布成功');