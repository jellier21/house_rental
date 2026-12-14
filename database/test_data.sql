-- =============================================================
-- 房屋信息租赁发布系统 - 演示数据
-- 依赖：先执行 house_rental.sql
-- 说明：
--   1. 所有日期使用 CURDATE() 相对计算，任何时间导入都能演示
--      "租赁中 / 即将到期 / 已到期 / 已完成 / 退房处理中"场景。
--   2. 演示账号仅限本地测试，不得用于生产。
--   3. 密码 = MD5(salt + 明文)，salt 为 8 位随机串。
-- =============================================================

USE `house_rental`;

-- -------------------------------------------------------------
-- 房主（id 1 张三, 2 李四），密码均为 123456
-- -------------------------------------------------------------
INSERT INTO `landlords` (`id`, `username`, `password`, `salt`, `name`, `phone`, `email`, `status`) VALUES
(1, 'zhangsan', 'f677970ef41d58d18e99a0da868da1cf', '3i7BPnJ2', '张三', '13800000001', 'zhangsan@example.com', 1),
(2, 'lisi',     '2e1be5cfbc33c9eb66a343bedade5dc8', 'yixBP3n8', '李四', '13800000002', 'lisi@example.com', 1);

-- -------------------------------------------------------------
-- 租客（id 1 王五, 2 赵六），密码均为 123456
-- -------------------------------------------------------------
INSERT INTO `tenants` (`id`, `username`, `password`, `salt`, `name`, `phone`, `email`, `status`) VALUES
(1, 'wangwu',  '9a52f0b53560a2783ded07b2b4f87d3e', 'MQoaT1KQ', '王五', '13900000001', 'wangwu@example.com', 1),
(2, 'zhaoliu', '7e6f764d3c4f4611d7949799905e6bb9', 'P4rWNNcC', '赵六', '13900000002', 'zhaoliu@example.com', 1);

-- -------------------------------------------------------------
-- 房屋（8 套，覆盖 available / rented / offline）
-- 注意：有有效租赁的房屋状态必须为 rented（本脚本保持一致）
-- -------------------------------------------------------------
INSERT INTO `houses` (`id`, `landlord_id`, `title`, `city`, `address`, `area`, `room_type`, `rent`, `deposit`, `description`, `main_image`, `status`) VALUES
(1, 1, '阳光花园两室一厅', '北京', '朝阳区阳光花园小区 2 栋 301', 90.00, '两室一厅', 5200.00, 5200.00, '南北通透，采光好，离地铁 500 米。', NULL, 'available'),
(2, 1, '阳光花园温馨一居', '北京', '朝阳区阳光花园小区 2 栋 302', 65.00, '一室一厅', 3800.00, 3800.00, '精装修，家具齐全，拎包入住。', NULL, 'rented'),
(3, 1, '金水湖畔大三居', '北京', '海淀区金水湖畔 5 栋 1201', 120.00, '三室两厅', 8500.00, 8500.00, '高档小区，家电齐全，适合家庭。', NULL, 'offline'),
(4, 1, '中央公园精装开间', '北京', '朝阳区中央公园公寓 B 座 808', 45.00, '开间', 2800.00, 2800.00, '适合单身或两人合住。', NULL, 'available'),
(5, 2, '和风雅居两居', '上海', '浦东新区和风雅居 1 栋 502', 88.00, '两室一厅', 5600.00, 5600.00, '江景房，视野开阔。', NULL, 'rented'),
(6, 2, '和风雅居舒适两居', '上海', '浦东新区和风雅居 1 栋 503', 70.00, '两室一厅', 4500.00, 4500.00, '近地铁 300 米，生活便利。', NULL, 'rented'),
(7, 1, '世纪新城三室一厅', '北京', '丰台区世纪新城 3 栋 1501', 100.00, '三室一厅', 6200.00, 6200.00, '学区房，精装修。', NULL, 'rented'),
(8, 2, '滨江花园一居', '上海', '杨浦区滨江花园 7 栋 2201', 55.00, '一室一厅', 3200.00, 3200.00, '高层视野好，拎包入住。', NULL, 'available');

-- -------------------------------------------------------------
-- 租房申请（状态覆盖 pending / approved / rejected / cancelled）
-- -------------------------------------------------------------
INSERT INTO `rental_applications`
(`id`, `house_id`, `tenant_id`, `expected_move_in_date`, `rental_months`, `message`, `status`, `landlord_remark`, `created_at`, `handled_at`) VALUES
-- id1：王五申请 H1（待处理，演示房主批准）
(1, 1, 1, DATE_ADD(CURDATE(), INTERVAL 10 DAY), 12, '您好，希望长期租住，收入稳定。', 'pending', NULL, DATE_SUB(CURDATE(), INTERVAL 3 DAY), NULL),
-- id2：王五申请 H2（已通过 → 租赁记录 R1）
(2, 2, 1, DATE_SUB(CURDATE(), INTERVAL 2 MONTH), 12, '非常喜欢这套房子。', 'approved', '同意，欢迎入住。', DATE_SUB(CURDATE(), INTERVAL 3 MONTH), DATE_SUB(CURDATE(), INTERVAL 2 MONTH)),
-- id3：赵六申请 H4（已拒绝）
(3, 4, 2, DATE_ADD(CURDATE(), INTERVAL 5 DAY), 6, '想短租半年。', 'rejected', '租期不足一年，暂不出租。', DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_SUB(CURDATE(), INTERVAL 8 DAY)),
-- id4：王五申请 H8（待处理，演示另一房主的申请）
(4, 8, 1, DATE_ADD(CURDATE(), INTERVAL 7 DAY), 12, '想搬到上海工作，看中这套。', 'pending', NULL, DATE_SUB(CURDATE(), INTERVAL 2 DAY), NULL),
-- id5：赵六申请 H8（已取消）
(5, 8, 2, DATE_ADD(CURDATE(), INTERVAL 15 DAY), 12, '先看看，后面再说。', 'cancelled', NULL, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_SUB(CURDATE(), INTERVAL 4 DAY)),
-- id6：赵六申请 H6（已通过 → 租赁记录 R2）
(6, 6, 2, DATE_SUB(CURDATE(), INTERVAL 25 DAY), 1, '短期过渡，先租一个月。', 'approved', '可以。', DATE_SUB(CURDATE(), INTERVAL 26 DAY), DATE_SUB(CURDATE(), INTERVAL 25 DAY)),
-- id7：赵六申请 H1（已通过 → 租赁记录 R3，历史已完成）
(7, 1, 2, DATE_SUB(CURDATE(), INTERVAL 14 MONTH), 12, '曾在此居住一年。', 'approved', '同意。', DATE_SUB(CURDATE(), INTERVAL 15 MONTH), DATE_SUB(CURDATE(), INTERVAL 14 MONTH)),
-- id8：王五申请 H7（已通过 → 租赁记录 R4，已到期动态显示）
(8, 7, 1, DATE_SUB(CURDATE(), INTERVAL 6 MONTH), 5, '看中学区，先租五个月。', 'approved', '同意。', DATE_SUB(CURDATE(), INTERVAL 7 MONTH), DATE_SUB(CURDATE(), INTERVAL 6 MONTH)),
-- id9：赵六申请 H5（已通过 → 租赁记录 R5，退房处理中）
(9, 5, 2, DATE_SUB(CURDATE(), INTERVAL 11 MONTH), 12, '工作调动，先约一年。', 'approved', '同意。', DATE_SUB(CURDATE(), INTERVAL 12 MONTH), DATE_SUB(CURDATE(), INTERVAL 11 MONTH));

-- -------------------------------------------------------------
-- 租赁记录（覆盖 active / checkout_pending / completed）
-- 计算规则：end_date = DATE_ADD(start_date, INTERVAL rental_months MONTH)
-- -------------------------------------------------------------
INSERT INTO `rental_records`
(`id`, `house_id`, `landlord_id`, `tenant_id`, `application_id`, `start_date`, `end_date`, `rent_amount`, `deposit_amount`, `status`, `created_at`, `updated_at`) VALUES
-- R1：H2 王五，长期租赁中（剩约 10 个月）
(1, 2, 1, 1, 2, DATE_SUB(CURDATE(), INTERVAL 2 MONTH), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 2 MONTH), INTERVAL 12 MONTH), 3800.00, 3800.00, 'active', DATE_SUB(CURDATE(), INTERVAL 2 MONTH), DATE_SUB(CURDATE(), INTERVAL 2 MONTH)),
-- R2：H6 赵六，即将到期（剩约 5 天）
(2, 6, 2, 2, 6, DATE_SUB(CURDATE(), INTERVAL 25 DAY), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 25 DAY), INTERVAL 1 MONTH), 4500.00, 4500.00, 'active', DATE_SUB(CURDATE(), INTERVAL 25 DAY), DATE_SUB(CURDATE(), INTERVAL 25 DAY)),
-- R3：H1 赵六，已完成（历史记录，退房已批准）
(3, 1, 1, 2, 7, DATE_SUB(CURDATE(), INTERVAL 14 MONTH), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 14 MONTH), INTERVAL 12 MONTH), 5200.00, 5200.00, 'completed', DATE_SUB(CURDATE(), INTERVAL 14 MONTH), DATE_SUB(CURDATE(), INTERVAL 2 MONTH)),
-- R4：H7 王五，已到期（end_date 已过，动态显示"已到期"）
(4, 7, 1, 1, 8, DATE_SUB(CURDATE(), INTERVAL 6 MONTH), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 6 MONTH), INTERVAL 5 MONTH), 6200.00, 6200.00, 'active', DATE_SUB(CURDATE(), INTERVAL 6 MONTH), DATE_SUB(CURDATE(), INTERVAL 6 MONTH)),
-- R5：H5 赵六，退房处理中
(5, 5, 2, 2, 9, DATE_SUB(CURDATE(), INTERVAL 11 MONTH), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 11 MONTH), INTERVAL 12 MONTH), 5600.00, 5600.00, 'checkout_pending', DATE_SUB(CURDATE(), INTERVAL 11 MONTH), DATE_SUB(CURDATE(), INTERVAL 3 DAY));

-- 校验脚本（导入后可执行查看期望结果）：
-- SELECT r.id, h.title, r.start_date, r.end_date,
--   IF(r.end_date < CURDATE() AND r.status <> 'completed', '已到期', '未到期') AS 显示状态
-- FROM rental_records r JOIN houses h ON h.id=r.house_id ORDER BY r.id;

-- -------------------------------------------------------------
-- 退房申请（pending / approved）
-- -------------------------------------------------------------
INSERT INTO `checkout_applications`
(`id`, `rental_record_id`, `tenant_id`, `reason`, `status`, `landlord_remark`, `created_at`, `handled_at`) VALUES
-- C1：赵六对 R5 提交退房（待处理，演示房主审批）
(1, 5, 2, '工作调动到杭州，需要搬走。', 'pending', NULL, DATE_SUB(CURDATE(), INTERVAL 3 DAY), NULL),
-- C2：赵六对 R3 的历史退房（已同意，对应已完成租赁）
(2, 3, 2, '租期结束，正常退房。', 'approved', '退房正常，卫生保持良好，押金全额退还。', DATE_SUB(CURDATE(), INTERVAL 3 MONTH), DATE_SUB(CURDATE(), INTERVAL 2 MONTH));

-- -------------------------------------------------------------
-- 聊天消息（覆盖多对会话、已读/未读）
-- 会话：张三-王五（租赁 R1）、张三-赵六（历史 R3）、李四-赵六（租赁 R2/R5）、李四-王五（申请中 A4）
-- -------------------------------------------------------------
INSERT INTO `chat_messages` (`landlord_id`, `tenant_id`, `sender`, `content`, `is_read`, `read_at`, `created_at`) VALUES
-- 张三 - 王五：长期租客会话，最近一条为房主发送且未读
(1, 1, 'tenant',  '张三您好，请问入住需要提供什么材料？', 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_SUB(CURDATE(), INTERVAL 4 DAY)),
(1, 1, 'landlord','王五您好，提供身份证和一份工作证明就可以。', 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_SUB(CURDATE(), INTERVAL 3 DAY)),
(1, 1, 'tenant',  '好的，我周末方便的话过去看房。', 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_SUB(CURDATE(), INTERVAL 2 DAY)),
(1, 1, 'landlord','好的，随时欢迎，到了提前说一声。', 0, NULL, DATE_SUB(CURDATE(), INTERVAL 1 DAY)),
-- 张三 - 赵六：历史租客会话（均已读）
(1, 2, 'tenant',  '张先生，退房时水电费什么时候结清？', 1, DATE_SUB(CURDATE(), INTERVAL 2 MONTH), DATE_SUB(CURDATE(), INTERVAL 2 MONTH)),
(1, 2, 'landlord','结算完退房当天一起处理，你方便就行。', 1, DATE_SUB(CURDATE(), INTERVAL 2 MONTH), DATE_SUB(CURDATE(), INTERVAL 2 MONTH)),
-- 李四 - 赵六：当前租客会话，租客发消息后房主未读
(2, 2, 'tenant',  '李四您好，和风雅居 503 的空调好像有点问题，方便看看吗？', 0, NULL, DATE_SUB(CURDATE(), INTERVAL 5 HOUR)),
(2, 2, 'tenant',  '麻烦尽快处理，谢谢！', 0, NULL, DATE_SUB(CURDATE(), INTERVAL 4 HOUR)),
-- 李四 - 赵六：关于退房申请
(2, 2, 'landlord','赵六您好，退房申请我看到了，这两天回复你。', 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_SUB(CURDATE(), INTERVAL 1 DAY)),
-- 李四 - 王五：申请中房源沟通（说明"申请中也视为业务关系"）
(2, 1, 'tenant',  '李四您好，我对滨江花园那套很感兴趣，租金还能再谈吗？', 0, NULL, DATE_SUB(CURDATE(), INTERVAL 1 DAY));