<?php
/**
 * 数据库操作类（封装 MySQLi）
 * 教材依据：
 *   - 第11章 11.12.1 数据库操作类：单例模式封装、连接/执行SQL/查询/关闭方法
 *   - 第7章 7.6节   SQL注入防御：mysqli_prepare + mysqli_stmt_bind_param 参数化查询
 *   - 第8章 8.4    登录：MD5+盐密码校验
 *
 * 使用约定：
 *   - 全项目只允许通过本类访问数据库，业务代码禁止直接 mysqli_connect。
 *   - SQL 一律参数化预处理，禁止字符串拼接用户输入。
 *   - 事务方法 begin/commit/rollback 用于批准租房、批准退房等一致性关键操作。
 */

class Database
{
    // 单例实例
    private static $_instance = null;

    // mysqli 连接对象
    private $_link = null;

    // 数据库配置（由 constructor 读取）
    private $_config = null;

    /**
     * 构造方法：读取配置并连接（教材 11.12.1 -> 构造方法 完成初始化）
     */
    private function __construct($config)
    {
        $this->_config = $config;
        $this->_connect();
    }

    // 私有化克隆，防止对象被复制（单例第二步，教材 11.11）
    private function __clone()
    {
    }

    /**
     * 获取单例（教材 11.11 单例模式第三部：静态方法）
     */
    public static function getInstance()
    {
        if (self::$_instance === null) {
            // 独立数据库配置文件（教材 7.4.1 分离数据库连接）
            // 优先读取本机真实配置 database.local.php（.gitignore 忽略，不入库）；
            // 不存在则回退到模板占位符配置，避免把真实连接参数提交进代码库。
            $localFile = __DIR__ . '/../config/database.local.php';
            $config = file_exists($localFile)
                ? require $localFile
                : require __DIR__ . '/../config/database.php';
            self::$_instance = new self($config);
        }
        return self::$_instance;
    }

    /**
     * 连接数据库服务器
     * 教材 7.3.1：mysqli_connect(host, username, password, dbname, port)
     * 教材 7.3.3：mysqli_set_charset 统一字符集
     */
    private function _connect()
    {
        $port = (int)$this->_config['port'];
        $this->_link = @mysqli_connect(
            $this->_config['host'],
            $this->_config['username'],
            $this->_config['password'],
            $this->_config['dbname'],
            $port
        );

        if (!$this->_link) {
            // 不向客户端泄露错误号或连接细节
            Response::error(CODE_SERVER_ERROR, '数据库连接失败，请检查数据库配置');
        }

        mysqli_set_charset($this->_link, $this->_config['charset']);
    }

    /**
     * 预处理并执行 SQL（教材 7.6 参数化查询）
     * @param string $sql    SQL 语句，参数用 ? 占位
     * @param array  $params 绑定参数数组（顺序与 ? 对应）
     * @return mysqli_stmt  预编译对象
     */
    private function _prepare($sql, $params)
    {
        $stmt = mysqli_prepare($this->_link, $sql);
        if (!$stmt) {
            Response::error(CODE_SERVER_ERROR, 'SQL 预处理失败');
        }

        if (!empty($params)) {
            // 根据参数类型生成绑定类型字符串：i 整数 / d 浮点 / s 字符串
            $types = '';
            foreach ($params as $p) {
                if (is_int($p)) {
                    $types .= 'i';
                } elseif (is_float($p)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
            }
            // mysqli_stmt_bind_param 需要引用传参，使用数组保存引用
            $args = array($stmt, $types);
            foreach ($params as $key => $value) {
                $args[] = &$params[$key];
            }
            call_user_func_array('mysqli_stmt_bind_param', $args);
        }

        mysqli_stmt_execute($stmt);
        return $stmt;
    }

    /**
     * 查询多条数据（SELECT）
     * @return array 关联数组（二维）
     * 教材 7.3.5：mysqli_fetch_all($res, MYSQLI_ASSOC)
     */
    public function fetchAll($sql, $params = array())
    {
        $stmt = $this->_prepare($sql, $params);
        $result = mysqli_stmt_get_result($stmt);
        $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
        mysqli_stmt_close($stmt);
        return $rows;
    }

    /**
     * 查询单条数据（SELECT ... LIMIT 1）
     * @return array|null 返回单行关联数组或 null
     */
    public function fetchOne($sql, $params = array())
    {
        $rows = $this->fetchAll($sql, $params);
        return !empty($rows) ? $rows[0] : null;
    }

    /**
     * 执行非查询 SQL（INSERT / UPDATE / DELETE）
     * @return int 受影响行数
     */
    public function execute($sql, $params = array())
    {
        $stmt = $this->_prepare($sql, $params);
        $affected = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        return $affected > 0 ? $affected : 0;
    }

    /**
     * 返回最近一次 INSERT 的自增 ID（教材 7.3.7 mysqli_insert_id）
     */
    public function insertId()
    {
        return mysqli_insert_id($this->_link);
    }

    /**
     * 开启事务（MySQLi 事务；教材未覆盖，为需求驱动补充，见 TEXTBOOK_TRACEABILITY N1）
     */
    public function beginTransaction()
    {
        mysqli_begin_transaction($this->_link);
    }

    /**
     * 提交事务
     */
    public function commit()
    {
        mysqli_commit($this->_link);
    }

    /**
     * 回滚事务
     */
    public function rollback()
    {
        mysqli_rollback($this->_link);
    }

    /**
     * 对单行记录加行锁（配合事务防止并发重复审批）
     * @return array|null 行数据；返回 null 表示不存在
     */
    public function lockRow($sql, $params = array())
    {
        // 调用方 SQL 必须以 "FOR UPDATE" 结尾（如 SELECT * FROM houses WHERE id=? FOR UPDATE）
        $stmt = $this->_prepare($sql, $params);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        return $row ? $row : null;
    }

    /**
     * 关闭数据库连接（教材 7.3.6 mysqli_close）
     */
    public function close()
    {
        if ($this->_link) {
            @mysqli_close($this->_link);
            $this->_link = null;
        }
    }

    /**
     * 返回底层 mysqli 对象（仅在需要原生函数时使用；业务代码一般不应直接调用）
     */
    public function getLink()
    {
        return $this->_link;
    }
}