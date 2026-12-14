<?php
/**
 * 管理员退出
 * 教材第8章 8.3.5 删除 Session
 *
 * POST /backend/admin/logout.php
 * 成功：{"code":200,"message":"退出成功","data":null}
 */

require_once __DIR__ . '/../common/init.php';

// 已登录才需要退出；未登录也视为成功（幂等）
Auth::logout();

Response::success(null, '退出成功');