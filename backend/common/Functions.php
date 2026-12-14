<?php
/**
 * 公共函数库
 * 教材依据：
 *   - 第4章 函数：自定义函数、参数默认值
 *   - 第5章 数据交互：$_GET / $_POST 取值
 *   - 缓冲输出与安全
 *
 * 说明：
 *   - 输入过滤主要做两端去空格 + 是否为空判断；真正的 SQL 防注入由 Database 预处理完成。
 *   - 单引号等特殊字符不必手动转义（预处理会处理）。
 */

/**
 * 获取请求参数（GET/POST 二选一，统一接口使用）
 * @param string $key    参数名
 * @param mixed  $default 默认值
 * @return mixed 字符串或默认值
 */
function param($key, $default = '')
{
    if (isset($_POST[$key])) {
        return trim($_POST[$key]);
    }
    if (isset($_GET[$key])) {
        return trim($_GET[$key]);
    }
    return $default;
}

/**
 * 获取 GET 参数
 */
function get($key, $default = '')
{
    return isset($_GET[$key]) ? trim($_GET[$key]) : $default;
}

/**
 * 获取 POST 参数
 */
function post($key, $default = '')
{
    return isset($_POST[$key]) ? trim($_POST[$key]) : $default;
}

/**
 * 判断必填参数是否为空
 * @param array  $inputs 参数名数组
 * @return string 第一个空的参数名；全有返回 ''
 */
function checkRequired($inputs)
{
    foreach ($inputs as $key) {
        if (post($key) === '') {
            return $key;
        }
    }
    return '';
}

/**
 * 分页参数规范化
 * @return array{page:int,page_size:int,offset:int}
 */
function paginate()
{
    // 兼容 GET 与 POST：列表接口使用 GET，写操作也支持筛选 POST
    $page = (int)param('page', 1);
    $page = $page < 1 ? 1 : $page;

    $pageSize = (int)param('page_size', 10);
    $pageSize = $pageSize < 1 ? 10 : $pageSize;
    if ($pageSize > MAX_PAGE_SIZE) {
        $pageSize = MAX_PAGE_SIZE;
    }

    $offset = ($page - 1) * $pageSize;
    return array('page' => $page, 'page_size' => $pageSize, 'offset' => $offset);
}

/**
 * 生成分页响应数据
 * @param int   $total    总条数
 * @param array $list     当前页数据
 * @param int   $page     页码
 * @param int   $pageSize 每页条数
 * @return array
 */
function pageResult($total, $list, $page, $pageSize)
{
    return array(
        'list' => $list,
        'total' => (int)$total,
        'page' => (int)$page,
        'page_size' => (int)$pageSize
    );
}

/**
 * 生成随机文件名（上传图片使用，避免用户原始文件名）
 * 教材第9章 9.3 文件上传 + 安全约束（不可预测文件名）
 */
function randomFileName()
{
    return date('YmdHis') . '_' . substr(md5(uniqid(mt_rand(), true)), 0, 12);
}

/**
 * 校验上传图片：大小、扩展名、MIME
 * @param array  $file  $_FILES 中的文件数组
 * @param string $field 字段名（用于错误提示）
 * @return array{0:bool,1:string} [是否通过, 错误信息/新文件名(无扩展)]
 */
function validateUploadImage($file, $field = 'image')
{
    if (!isset($file[$field])) {
        return array(false, '请选择要上传的图片');
    }

    $f = $file[$field];

    // 上传出错（PHP 配置层拦截）
    if ($f['error'] !== UPLOAD_ERR_OK) {
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
            return array(false, '图片大小超出限制');
        }
        return array(false, '图片上传失败，请选择正确的图片文件');
    }

    // 大小限制（config.php UPLOAD_MAX_SIZE = 2MB；PHP upload_max_filesize 也默认 2M 兜底）
    if ($f['size'] > UPLOAD_MAX_SIZE) {
        return array(false, '图片大小不能超过 2MB');
    }

    // 扩展名白名单
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $allowExt = array('jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp');
    if (!in_array($ext, $allowExt, true)) {
        return array(false, '仅支持 jpg/png/gif 等常见图片格式');
    }

    // MIME 类型校验（getimagesize 可同时验证是否为真实图片）
    $info = @getimagesize($f['tmp_name']);
    if ($info === false) {
        return array(false, '文件不是有效的图片');
    }
    $allowMime = array('image/jpeg', 'image/png', 'image/gif', 'image/bmp', 'image/webp');
    if (!in_array($info['mime'], $allowMime, true)) {
        return array(false, '文件类型不符合要求');
    }

    return array(true, $ext);
}

/**
 * 校验聊天双方是否存在业务关系（阶段 7 核心安全约束）
 * 依据：04_API_CONTRACT.md §4 / DATABASE_DESIGN.md §3.8 —— 收发双方
 *       (landlord_id, tenant_id) 必须存在 rental_applications 或 rental_records 关联。
 * "有业务关系"定义：该租客向该房主名下房屋提交过租房申请（含已处理/取消），
 *                   或与该房主存在租赁记录（含历史/已完成）。
 * 不存在业务关系返回 false，接口必须拒绝，不允许凭前端任意传参放行。
 *
 * @param int $landlordId 房主 ID
 * @param int $tenantId   租客 ID
 * @return bool 是否有业务关系
 */
function chatHasRelation($landlordId, $tenantId)
{
    $db = Database::getInstance();

    // 申请关联：该租客向该房主存在房屋交集的申请
    $applications = $db->fetchOne(
        'SELECT a.id FROM rental_applications a
         JOIN houses h ON h.id = a.house_id
         WHERE a.tenant_id = ? AND h.landlord_id = ?
         LIMIT 1',
        array($tenantId, $landlordId)
    );
    if ($applications !== null) {
        return true;
    }

    // 租赁关联：该租客与该房主存在租赁记录
    $rentals = $db->fetchOne(
        'SELECT id FROM rental_records
         WHERE tenant_id = ? AND landlord_id = ?
         LIMIT 1',
        array($tenantId, $landlordId)
    );
    if ($rentals !== null) {
        return true;
    }

    return false;
}