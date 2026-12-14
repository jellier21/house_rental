<?php
/**
 * 认证与会话辅助类
 * 教材依据：第8章 Session（session_start / $_SESSION / session_destroy）
 *
 * 职责：
 *   - 登录态写入 / 读取 / 清除
 *   - 三角色接口鉴权（admin / landlord / tenant）
 *   - 密码 MD5+盐生成与校验（教材 8.4 案例：注册时生成盐，登录时按同算法比对）
 */

class Auth
{
    /**
     * 写入登录态
     * @param string $role  角色：admin / landlord / tenant
     * @param int    $id    账号 ID
     */
    public static function setLogin($role, $id)
    {
        // 确保会话已启动（config.php 在 Web 环境自动启动；此处兜底）
        if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
            session_start();
        }
        $_SESSION['role'] = $role;
        $_SESSION[$role . '_id'] = $id;
        // 刷新会话 ID，防止会话固定攻击（仅当会话已激活且头未发送时可安全执行）
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
    }

    /**
     * 检查是否已登录，返回角色字符串，未登录返回 false
     */
    public static function role()
    {
        if (isset($_SESSION['role'])) {
            return $_SESSION['role'];
        }
        return false;
    }

    /**
     * 获取当前登录用户 ID（按角色取对应 Session 键）
     * @param string $role 角色
     * @return int|null 未登录该角色返回 null
     */
    public static function userId($role)
    {
        $key = $role . '_id';
        if (isset($_SESSION[$key])) {
            return (int)$_SESSION[$key];
        }
        return null;
    }

    /**
     * 强制要求指定角色的登录态，否则返回 401
     * @param string $role 期望角色
     * @return int 当前登录的该角色用户 ID
     */
    public static function requireLogin($role)
    {
        $currentRole = self::role();
        if ($currentRole !== $role) {
            if ($currentRole === false) {
                Response::error(CODE_UNAUTHORIZED, '请先登录');
            }
            Response::error(CODE_FORBIDDEN, '无权限访问');
        }
        $id = self::userId($role);
        if ($id === null) {
            Response::error(CODE_UNAUTHORIZED, '登录信息不完整，请重新登录');
        }
        return $id;
    }

    /**
     * 清除登录态（退出登录，教材 8.3.5）
     */
    public static function logout()
    {
        // 会话可能未启动（如 CLI 测试），按状态处理
        if (session_status() === PHP_SESSION_ACTIVE) {
            // 清空 Session 数据
            $_SESSION = array();
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                // 删除客户端 Session Cookie
                if (!headers_sent()) {
                    setcookie(session_name(), '', time() - 42000,
                        $params['path'], $params['domain'], $params['secure'], $params['httponly']);
                }
            }
            session_destroy();
        }
    }

    /**
     * 生成密码哈希：MD5(盐 + 明文)
     * 教材 8.4：对用户密码进行 MD5 加密，并使用加盐的方式增强其安全性
     * @param string $password 明文密码
     * @param string $salt     盐值（已存在则传现有盐，否则随机生成）
     * @return array{0:string,1:string} [密码哈希, 盐值]
     */
    public static function hashPassword($password, $salt = '')
    {
        if ($salt === '') {
            // 生成 8 位随机盐
            $salt = self::generateSalt();
        }
        return array(md5($salt . $password), $salt);
    }

    /**
     * 校验密码
     * @param string $password      明文密码（用户输入）
     * @param string $storedHash    存储的哈希
     * @param string $salt          存储的盐值
     * @return bool
     */
    public static function verifyPassword($password, $storedHash, $salt)
    {
        return md5($salt . $password) === $storedHash;
    }

    /**
     * 生成长度为 8 的随机盐（字母数字）
     */
    public static function generateSalt()
    {
        $str = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $salt = '';
        $len = strlen($str) - 1;
        for ($i = 0; $i < 8; $i++) {
            $salt .= $str[mt_rand(0, $len)];
        }
        return $salt;
    }
}