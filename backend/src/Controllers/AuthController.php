<?php
declare(strict_types=1);
namespace Riad\Controllers;
use Riad\Api\HttpException;
use Riad\Api\Request;
use Riad\Services\AuthService;
use Riad\Services\RateLimiter;
final class AuthController {
    public function __construct(private AuthService $auth,private RateLimiter $limiter){}
    public function register(array $params): array {$this->limiter->hit('register:' . ($_SERVER['REMOTE_ADDR']??'unknown'));$data=Request::body();return $this->auth->register($data);}
    public function login(array $params): array {$data=Request::body();$this->limiter->hit('login-ip:' . ($_SERVER['REMOTE_ADDR']??'unknown'));$email=is_string($data['email']??null)?strtolower($data['email']):'';$this->limiter->hit('login-email:' . $email);return $this->auth->login($data);}
    public function logout(array $params): array {$this->auth->requireActor();$this->auth->logout();return ['data'=>['message'=>'Logged out.']];}
    public function profile(array $params): array {$actor=$this->auth->requireActor();return ['data'=>$actor];}
}
