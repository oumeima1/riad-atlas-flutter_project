<?php
declare(strict_types=1);
namespace Riad\Services;
use PDO;
use Riad\Api\HttpException;
final class RateLimiter {
    public function __construct(private PDO $db, private array $config) {}
    public function hit(string $key): void {
        $bucket = hash('sha256', $key); $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $start = $now->modify('-' . max(1, $this->config['rate_limit_window_seconds']) . ' seconds')->format('Y-m-d H:i:s');
        $this->db->beginTransaction();
        try {
            $seed = $this->db->prepare('INSERT INTO rate_limits (bucket,window_started_at,attempts) VALUES (?,?,0) ON DUPLICATE KEY UPDATE bucket=VALUES(bucket)'); $seed->execute([$bucket,$now->format('Y-m-d H:i:s')]);
            $stmt = $this->db->prepare('SELECT window_started_at,attempts FROM rate_limits WHERE bucket=? FOR UPDATE'); $stmt->execute([$bucket]); $row=$stmt->fetch();
            if ($row['window_started_at'] < $start) { $stmt=$this->db->prepare('UPDATE rate_limits SET window_started_at=?,attempts=1 WHERE bucket=?'); $stmt->execute([$now->format('Y-m-d H:i:s'),$bucket]); $attempts=1; }
            else { $attempts=min(65535,(int)$row['attempts']+1); $stmt=$this->db->prepare('UPDATE rate_limits SET attempts=? WHERE bucket=?'); $stmt->execute([$attempts,$bucket]); }
            $this->db->commit();
            if ($attempts > $this->config['rate_limit_max_attempts']) throw new HttpException(429, 'rate_limited', 'Too many attempts. Please wait and try again.');
        } catch (\Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }
}
