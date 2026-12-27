<?php
declare(strict_types=1);
namespace Riad\Services;

use PDO;
use Riad\Api\HttpException;
use Riad\Api\Request;

final class AuthService {
    public function __construct(private PDO $db, private array $config) {}
    public function register(array $data): array {
        $name = trim(is_string($data['name'] ?? null) ? $data['name'] : '');
        $email = strtolower(trim(is_string($data['email'] ?? null) ? $data['email'] : ''));
        $phone = trim(is_string($data['phone'] ?? null) ? $data['phone'] : '');
        $password = is_string($data['password'] ?? null) ? $data['password'] : '';
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) throw new HttpException(422, 'validation_error', 'Name must be between 2 and 120 characters.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) throw new HttpException(422, 'validation_error', 'A valid email address is required.');
        if (strlen($password) < 12 || strlen($password) > 200) throw new HttpException(422, 'validation_error', 'Password must contain at least 12 characters.');
        if ($phone !== '' && !preg_match('/^[+0-9 ().-]{7,32}$/', $phone)) throw new HttpException(422, 'validation_error', 'Phone number format is invalid.');
        try {
            $stmt = $this->db->prepare('INSERT INTO users (name,email,phone,password_hash) VALUES (?,?,?,?)');
            $stmt->execute([$name, $email, $phone === '' ? null : $phone, password_hash($password, PASSWORD_DEFAULT)]);
        } catch (\PDOException $error) {
            if ($error->getCode() === '23000') throw new HttpException(409, 'email_in_use', 'An account with this email already exists.');
            throw $error;
        }
        return $this->issueToken('user', (int)$this->db->lastInsertId(), ['id' => (int)$this->db->lastInsertId(), 'name' => $name, 'email' => $email, 'phone' => $phone ?: null]);
    }
    public function login(array $data): array {
        $email = strtolower(trim(is_string($data['email'] ?? null) ? $data['email'] : '')); $password = is_string($data['password'] ?? null) ? $data['password'] : '';
        if ($email === '' || $password === '') throw new HttpException(422, 'validation_error', 'Email and password are required.');
        $stmt = $this->db->prepare('SELECT id,name,email,phone,password_hash FROM users WHERE email = ? AND is_active = 1'); $stmt->execute([$email]); $row = $stmt->fetch(); $type = 'user';
        if (!$row) { $stmt = $this->db->prepare('SELECT id,name,email,NULL AS phone,password_hash FROM admins WHERE email = ? AND is_active = 1'); $stmt->execute([$email]); $row = $stmt->fetch(); $type = 'admin'; }
        if (!$row || !password_verify($password, $row['password_hash'])) throw new HttpException(401, 'invalid_credentials', 'Email or password is incorrect.');
        if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
            $table = $type === 'admin' ? 'admins' : 'users';
            $update = $this->db->prepare("UPDATE {$table} SET password_hash = ? WHERE id = ?"); $update->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
        }
        unset($row['password_hash']); $row['id'] = (int)$row['id'];
        return $this->issueToken($type, $row['id'], $row);
    }
    private function issueToken(string $type, int $id, array $actor): array {
        $plain = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
        $expires = new \DateTimeImmutable('+' . max(1, $this->config['token_ttl_hours']) . ' hours', new \DateTimeZone('UTC'));
        $column = $type === 'admin' ? 'admin_id' : 'user_id';
        $stmt = $this->db->prepare("INSERT INTO api_tokens ({$column},token_hash,expires_at) VALUES (?,?,?)");
        $stmt->execute([$id, hash('sha256', $plain), $expires->format('Y-m-d H:i:s')]);
        return ['data' => ['token' => $plain, 'token_type' => 'Bearer', 'expires_at' => $expires->format(DATE_ATOM), 'actor_type' => $type, 'user' => $actor]];
    }
    public function requireActor(bool $adminOnly = false): array {
        $plain = Request::bearer(); if ($plain === null) throw new HttpException(401, 'unauthenticated', 'A valid bearer token is required.');
        $stmt = $this->db->prepare('SELECT t.user_id,t.admin_id,t.expires_at,u.is_active AS user_active,u.name AS user_name,u.email AS user_email,u.phone AS user_phone,a.is_active AS admin_active,a.name AS admin_name,a.email AS admin_email FROM api_tokens t LEFT JOIN users u ON u.id=t.user_id LEFT JOIN admins a ON a.id=t.admin_id WHERE t.token_hash=?');
        $stmt->execute([hash('sha256', $plain)]); $row = $stmt->fetch();
        if (!$row || strtotime($row['expires_at'] . ' UTC') <= time()) throw new HttpException(401, 'unauthenticated', 'Token is invalid or expired.');
        if ($row['admin_id'] !== null) { if (!(bool)$row['admin_active']) throw new HttpException(401, 'unauthenticated', 'Administrator account is inactive.'); return ['type' => 'admin', 'id' => (int)$row['admin_id'], 'name' => $row['admin_name'], 'email' => $row['admin_email']]; }
        if (!(bool)$row['user_active']) throw new HttpException(401, 'unauthenticated', 'User account is inactive.');
        if ($adminOnly) throw new HttpException(403, 'forbidden', 'Administrator access is required.');
        return ['type' => 'user', 'id' => (int)$row['user_id'], 'name' => $row['user_name'], 'email' => $row['user_email'], 'phone' => $row['user_phone']];
    }
    public function logout(): void { $plain = Request::bearer(); if ($plain !== null) { $stmt=$this->db->prepare('DELETE FROM api_tokens WHERE token_hash=?'); $stmt->execute([hash('sha256',$plain)]); } }
    public function listUsers(): array { $stmt=$this->db->query('SELECT id,name,email,phone,is_active,created_at FROM users ORDER BY created_at DESC LIMIT 500');return $stmt->fetchAll(); }
    public function setUserActive(int $id,bool $active): array { $stmt=$this->db->prepare('UPDATE users SET is_active=? WHERE id=?');$stmt->execute([$active,$id]);if($stmt->rowCount()===0){$check=$this->db->prepare('SELECT id FROM users WHERE id=?');$check->execute([$id]);if(!$check->fetchColumn())throw new HttpException(404,'user_not_found','User not found.');}if(!$active){$revoke=$this->db->prepare('DELETE FROM api_tokens WHERE user_id=?');$revoke->execute([$id]);}$out=$this->db->prepare('SELECT id,name,email,phone,is_active,created_at FROM users WHERE id=?');$out->execute([$id]);return $out->fetch(); }
}
