<?php
declare(strict_types=1);
namespace Riad\Api;
final class Request {
    public static function body(): array {
        $raw = file_get_contents('php://input');
        if ($raw === '' || $raw === false) return [];
        try { $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR); }
        catch (\JsonException) { throw new HttpException(400, 'invalid_json', 'Request body must contain valid JSON.'); }
        if (!is_array($data)) throw new HttpException(400, 'invalid_json', 'JSON body must be an object.');
        return $data;
    }
    public static function bearer(): ?string {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        return preg_match('/^Bearer\s+([A-Za-z0-9._~-]+)$/i', $header, $matches) === 1 ? $matches[1] : null;
    }
}
