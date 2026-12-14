<?php
/**
 * 公共加载入口
 * 教材第13章 13.4：公共类、函数位于 lib 目录，集中引入
 *
 * 所有业务接口文件第一行引入本文件：
 *   require_once __DIR__ . '/../common/init.php';
 */

// 1. 加载应用配置（设置字符集、CORS、Session）
require_once __DIR__ . '/../config/config.php';

// 2. 加载数据库配置（由 Database 类自行读取，仅获取一次）
//    此处不直接 include，避免多处重复连接

// 3. 加载公共类与函数
require_once __DIR__ . '/Response.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Functions.php';