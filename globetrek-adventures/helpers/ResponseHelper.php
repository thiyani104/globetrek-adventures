<?php
declare(strict_types=1);

class ResponseHelper {
    /**
     * Send a JSON response with proper headers.
     * @param array $data   Data to encode as JSON.
     * @param int $status   HTTP status code (default 200).
     */
    public static function json(array $data, int $status = 200): void {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
    }
}
?>
