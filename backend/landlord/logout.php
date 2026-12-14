<?php
/**
 * 房主退出
 * 教材第8章 8.3.5 删除 Session
 *
 * POST /backend/landlord/logout.php
 */

require_once __DIR__ . '/../common/init.php';

Auth::logout();

Response::success(null, '退出成功');