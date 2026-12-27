<?php
declare(strict_types=1);
namespace Riad\Middleware;

use Riad\Api\HttpException;
use Riad\Services\AuthService;

final class AuthMiddleware {
    public function __construct(private AuthService $auth) {}
    public function authenticated(): array { return $this->auth->requireActor(); }
    public function customer(): array { $actor=$this->authenticated();if($actor['type']!=='user')throw new HttpException(403,'forbidden','Customer account is required.');return $actor; }
    public function administrator(): array { return $this->auth->requireActor(true); }
}
