-- =============================================================
-- 房屋信息租赁发布系统 - 数据库建表脚本
-- 数据库：house_rental  字符集：utf8mb4  引擎：InnoDB
-- 目标版本：MySQL 8.1（本脚本语法兼容 MySQL 8.x）
-- 设计依据：docs/DATABASE_DESIGN.md
-- =============================================================

-- 建库
CREATE DATABASE IF NOT EXISTS `house_rental`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `house_rental`;

-- -------------------------------------------------------------
-- 1. admins 管理员表
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '管理员ID（主键）',
  `username`   VARCHAR(50)  NOT NULL COMMENT '登录账号',
  `password`   CHAR(32)     NOT NULL COMMENT '密码（MD5(salt+明文)）',
  `salt`       CHAR(8)      NOT NULL COMMENT '密码盐值',
  `real_name`  VARCHAR(50)  DEFAULT NULL COMMENT '姓名',
  `status`     TINYINT      NOT NULL DEFAULT 1 COMMENT '状态：1启用 0禁用',
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='管理员表';

-- -------------------------------------------------------------
-- 2. landlords 房主表
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `landlords`;
CREATE TABLE `landlords` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '房主ID（主键）',
  `username`   VARCHAR(50)  NOT NULL COMMENT '登录账号',
  `password`   CHAR(32)     NOT NULL COMMENT '密码（MD5(salt+明文)）',
  `salt`       CHAR(8)      NOT NULL COMMENT '密码盐值',
  `name`       VARCHAR(50)  DEFAULT NULL COMMENT '房主姓名',
  `phone`      VARCHAR(20)  DEFAULT NULL COMMENT '手机号',
  `email`      VARCHAR(100) DEFAULT NULL COMMENT '邮箱',
  `status`     TINYINT      NOT NULL DEFAULT 1 COMMENT '状态：1启用 0禁用',
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='房主表';

-- -------------------------------------------------------------
-- 3. tenants 租客表
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `tenants`;
CREATE TABLE `tenants` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '租客ID（主键）',
  `username`   VARCHAR(50)  NOT NULL COMMENT '登录账号',
  `password`   CHAR(32)     NOT NULL COMMENT '密码（MD5(salt+明文)）',
  `salt`       CHAR(8)      NOT NULL COMMENT '密码盐值',
  `name`       VARCHAR(50)  DEFAULT NULL COMMENT '姓名',
  `phone`      VARCHAR(20)  DEFAULT NULL COMMENT '手机号',
  `email`      VARCHAR(100) DEFAULT NULL COMMENT '邮箱',
  `status`     TINYINT      NOT NULL DEFAULT 1 COMMENT '状态：1启用 0禁用',
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='租客表';

-- -------------------------------------------------------------
-- 4. houses 房屋表
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `houses`;
CREATE TABLE `houses` (
  `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT COMMENT '房屋ID（主键）',
  `landlord_id` INT UNSIGNED  NOT NULL COMMENT '所属房主ID（外键）',
  `title`       VARCHAR(100)  NOT NULL COMMENT '房屋标题',
  `city`        VARCHAR(50)   NOT NULL COMMENT '城市',
  `address`     VARCHAR(255)  NOT NULL COMMENT '详细地址',
  `area`        DECIMAL(6,2)  NOT NULL DEFAULT 0 COMMENT '面积（平方米）',
  `room_type`   VARCHAR(30)   NOT NULL COMMENT '户型，如：一室一厅',
  `rent`        DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT '月租金（元）',
  `deposit`     DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT '押金（元）',
  `description` TEXT          COMMENT '房屋描述',
  `main_image`  VARCHAR(255)  DEFAULT NULL COMMENT '主图相对路径，如 /uploads/houses/xxx.jpg',
  `status`      ENUM('available','rented','offline','deleted') NOT NULL DEFAULT 'available' COMMENT '房屋状态：available可出租 rented已出租 offline已下架 deleted已删除',
  `created_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_landlord` (`landlord_id`),
  KEY `idx_status` (`status`),
  KEY `idx_city` (`city`),
  CONSTRAINT `fk_houses_landlord` FOREIGN KEY (`landlord_id`) REFERENCES `landlords` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='房屋表';

-- -------------------------------------------------------------
-- 5. rental_applications 租房申请表
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `rental_applications`;
CREATE TABLE `rental_applications` (
  `id`                     INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '申请ID（主键）',
  `house_id`               INT UNSIGNED NOT NULL COMMENT '申请房屋ID（外键）',
  `tenant_id`              INT UNSIGNED NOT NULL COMMENT '申请租客ID（外键）',
  `expected_move_in_date`  DATE         NOT NULL COMMENT '期望入住日期（租赁开始日期来源）',
  `rental_months`          INT UNSIGNED NOT NULL DEFAULT 12 COMMENT '期望租期（月），用于计算结束日期',
  `message`                VARCHAR(500) DEFAULT NULL COMMENT '申请说明',
  `status`                 ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending' COMMENT '申请状态：pending待处理 approved已通过 rejected已拒绝 cancelled已取消',
  `landlord_remark`        VARCHAR(500) DEFAULT NULL COMMENT '房主处理备注',
  `created_at`             DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `handled_at`             DATETIME     DEFAULT NULL COMMENT '房主处理时间',
  PRIMARY KEY (`id`),
  KEY `idx_house` (`house_id`),
  KEY `idx_tenant` (`tenant_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_app_house`  FOREIGN KEY (`house_id`)  REFERENCES `houses` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_app_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='租房申请表';

-- -------------------------------------------------------------
-- 6. rental_records 租赁记录表
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `rental_records`;
CREATE TABLE `rental_records` (
  `id`             INT UNSIGNED  NOT NULL AUTO_INCREMENT COMMENT '租赁记录ID（主键）',
  `house_id`       INT UNSIGNED  NOT NULL COMMENT '房屋ID（外键）',
  `landlord_id`    INT UNSIGNED  NOT NULL COMMENT '房主ID（外键，冗余便于查询）',
  `tenant_id`      INT UNSIGNED  NOT NULL COMMENT '租客ID（外键）',
  `application_id` INT UNSIGNED  NOT NULL COMMENT '来源申请ID（外键，唯一）',
  `start_date`     DATE          NOT NULL COMMENT '租赁开始日期',
  `end_date`       DATE          NOT NULL COMMENT '租赁结束日期',
  `rent_amount`    DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT '月租金快照（元）',
  `deposit_amount` DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT '押金快照（元）',
  `status`         ENUM('active','checkout_pending','completed') NOT NULL DEFAULT 'active' COMMENT '租赁状态：active租赁中 checkout_pending退房处理中 completed已完成（expired由结束日期动态计算）',
  `created_at`     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at`     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_application` (`application_id`),
  KEY `idx_house` (`house_id`),
  KEY `idx_landlord` (`landlord_id`),
  KEY `idx_tenant` (`tenant_id`),
  KEY `idx_status` (`status`),
  KEY `idx_end_date` (`end_date`),
  CONSTRAINT `fk_rec_house`      FOREIGN KEY (`house_id`)       REFERENCES `houses` (`id`)               ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_rec_landlord`   FOREIGN KEY (`landlord_id`)    REFERENCES `landlords` (`id`)            ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_rec_tenant`     FOREIGN KEY (`tenant_id`)      REFERENCES `tenants` (`id`)              ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_rec_application` FOREIGN KEY (`application_id`) REFERENCES `rental_applications` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='租赁记录表';

-- 说明：同一房屋同一时刻最多一条有效租赁（status='active' 或 'checkout_pending'），
-- 由审批业务在事务中 SELECT ... FOR UPDATE 复查保证（见 DATABASE_DESIGN.md §5）。

-- -------------------------------------------------------------
-- 7. checkout_applications 退房申请表
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `checkout_applications`;
CREATE TABLE `checkout_applications` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '退房申请ID（主键）',
  `rental_record_id`  INT UNSIGNED NOT NULL COMMENT '租赁记录ID（外键）',
  `tenant_id`         INT UNSIGNED NOT NULL COMMENT '租客ID（外键）',
  `reason`            VARCHAR(500) NOT NULL COMMENT '退房原因',
  `status`            ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending' COMMENT '退房状态：pending待处理 approved已同意 rejected已拒绝 cancelled已取消',
  `landlord_remark`   VARCHAR(500) DEFAULT NULL COMMENT '房主处理备注',
  `created_at`        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `handled_at`        DATETIME     DEFAULT NULL COMMENT '处理时间',
  PRIMARY KEY (`id`),
  KEY `idx_rental` (`rental_record_id`),
  KEY `idx_tenant` (`tenant_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_co_rental` FOREIGN KEY (`rental_record_id`) REFERENCES `rental_records` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_co_tenant` FOREIGN KEY (`tenant_id`)        REFERENCES `tenants` (`id`)        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='退房申请表';

-- -------------------------------------------------------------
-- 8. chat_messages 聊天消息表
-- -------------------------------------------------------------
DROP TABLE IF EXISTS `chat_messages`;
CREATE TABLE `chat_messages` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '消息ID（主键）',
  `landlord_id`  INT UNSIGNED NOT NULL COMMENT '会话房主方ID（外键）',
  `tenant_id`    INT UNSIGNED NOT NULL COMMENT '会话租客方ID（外键）',
  `sender`       ENUM('landlord','tenant') NOT NULL COMMENT '发送者角色',
  `content`      VARCHAR(1000) NOT NULL COMMENT '消息内容',
  `is_read`      TINYINT      NOT NULL DEFAULT 0 COMMENT '已读状态：0未读 1已读',
  `read_at`      DATETIME     DEFAULT NULL COMMENT '已读时间',
  `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '发送时间',
  PRIMARY KEY (`id`),
  KEY `idx_parties` (`landlord_id`, `tenant_id`),
  KEY `idx_sender` (`sender`),
  KEY `idx_read` (`is_read`),
  CONSTRAINT `fk_msg_landlord` FOREIGN KEY (`landlord_id`) REFERENCES `landlords` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_msg_tenant`   FOREIGN KEY (`tenant_id`)   REFERENCES `tenants` (`id`)   ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='聊天消息表';

-- =============================================================
-- 初始数据：默认管理员
-- 账号 admin / 密码 admin123
-- 密码 = MD5('lBy4vpie' + 'admin123') = 284e6c9a85cf2c6966a67060ac22e161
-- （仅供本地演示，测试数据见 test_data.sql）
-- =============================================================
INSERT INTO `admins` (`username`, `password`, `salt`, `real_name`, `status`) VALUES
('admin', '284e6c9a85cf2c6966a67060ac22e161', 'lBy4vpie', '系统管理员', 1);