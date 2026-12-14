<?php
/**
 * 房主上传房屋主图
 * 教材第9章 9.3.1 move_uploaded_file + 第11章 11.12.2 文件上传类思想
 * 安全约束：
 *   - 上传目录 backend/uploads/houses/
 *   - 检查大小（2MB）、扩展名、MIME（getimagesize）
 *   - 文件名随机生成，不用用户原始名
 *   - 只允许上传到自己的房屋
 *
 * POST /backend/landlord/house_image_upload.php （multipart/form-data）
 * 参数：house_id, image(file)
 * 成功：{"code":200,"message":"上传成功","data":{"path":"/uploads/houses/xxx.jpg"}}
 */

require_once __DIR__ . '/../common/init.php';

$landlordId = Auth::requireLogin('landlord');
$houseId = (int)post('house_id', 0);
if ($houseId <= 0) {
    Response::error(CODE_PARAM_ERROR, '参数不正确');
}

$db = Database::getInstance();

// 归属校验
$house = $db->fetchOne(
    'SELECT id, status FROM houses WHERE id = ? AND landlord_id = ?',
    array($houseId, $landlordId)
);
if ($house === null) {
    Response::error(CODE_NOT_FOUND, '房屋不存在');
}
// 已逻辑删除的房屋不可上传图片
if ($house['status'] === 'deleted') {
    Response::error(CODE_PARAM_ERROR, '该房屋已删除，不能上传图片');
}

// 上传图片校验（validateUploadImage 返回 [是否通过, 扩展名/错误信息]）
list($ok, $msg) = validateUploadImage($_FILES, 'image');
if (!$ok) {
    Response::error(CODE_PARAM_ERROR, $msg);
}
$ext = $msg;

$uploadDir = __DIR__ . '/../uploads/houses/';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0777, true);
}

// 随机文件名 + 扩展名
$newName = randomFileName() . '.' . $ext;
$destPath = $uploadDir . $newName;

if (!move_uploaded_file($_FILES['image']['tmp_name'], $destPath)) {
    Response::error(CODE_SERVER_ERROR, '文件保存失败');
}

$webPath = '/uploads/houses/' . $newName;

// 更新房屋主图
$db->execute(
    'UPDATE houses SET main_image = ?, updated_at = NOW() WHERE id = ? AND landlord_id = ?',
    array($webPath, $houseId, $landlordId)
);

Response::success(array('path' => $webPath), '上传成功');