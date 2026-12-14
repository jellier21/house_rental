<?php
/**
 * 统一 JSON 响应类
 * 说明：教材面向 HTML 页面输出，JSON 输出为前后端分离需求补充
 * （见 docs/TEXTBOOK_TRACEABILITY.md N2），使用 PHP 基础 json_encode 实现。
 *
 * 统一格式：{"code":200,"message":"操作成功","data":{}}
 */

class Response
{
    /**
     * 输出成功响应
     * @param mixed $data
     */
    public static function success($data = null, $message = '操作成功')
    {
        self::output(CODE_SUCCESS, $message, $data);
    }

    /**
     * 输出错误响应
     * @param int    $code    业务错误码
     * @param string $message 错误信息（不包含 SQL、堆栈、密码等敏感信息）
     */
    public static function error($code, $message = '操作失败')
    {
        self::output($code, $message, null);
    }

    /**
     * 统一输出 JSON 并结束脚本
     */
    private static function output($code, $message, $data)
    {
        // 设置对应的 HTTP 状态码
        if ($code === CODE_UNAUTHORIZED) {
            http_response_code(401);
        } elseif ($code === CODE_FORBIDDEN) {
            http_response_code(403);
        } elseif ($code === CODE_NOT_FOUND) {
            http_response_code(404);
        } elseif ($code === CODE_PARAM_ERROR) {
            http_response_code(400);
        } elseif ($code === CODE_SERVER_ERROR) {
            http_response_code(500);
        } else {
            http_response_code(200);
        }

        $result = array(
            'code' => $code,
            'message' => $message,
            'data' => $data
        );

        // config.php 已设置 Content-Type: application/json
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit;
    }
}