<?php
/**
 * 数据库连接配置（模板）
 * 教材第7章 7.4.1：分离数据库连接，独立管理
 *
 * 本文件为"配置模板"，只含占位符，提交 Git 安全。
 * 你的本机真实连接参数请填写到 database.local.php（已 gitignore），
 * Database 类会自动优先读取 local 文件，详见 common/Database.php。
 */
return array(
    "host" => "127.0.0.1",
    "port" => "3306",
    "dbname" => "house_rental",
    "username" => "root",
    "password" => "123456",
    "charset" => "utf8mb4"
);