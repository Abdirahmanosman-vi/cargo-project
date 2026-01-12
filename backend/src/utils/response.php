<?php

class Response {
    public static function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    public static function success($message, $data = null, $statusCode = 200) {
        self::json([
            'success' => true,
            'message' => $message,
            'data' => $data
        ], $statusCode);
    }

    public static function error($message, $errors = null, $statusCode = 400) {
        self::json([
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ], $statusCode);
    }

    public static function unauthorized($message = 'Unauthorized') {
        self::error($message, null, 401);
    }

    public static function forbidden($message = 'Forbidden') {
        self::error($message, null, 403);
    }

    public static function notFound($message = 'Resource not found') {
        self::error($message, null, 404);
    }

    public static function serverError($message = 'Internal server error') {
        self::error($message, null, 500);
    }
}
