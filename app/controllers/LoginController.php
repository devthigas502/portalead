<?php

class LoginController {
    
    public function index(): void {
        echo "Login page";
    }
    
    public function auth(string $id): void {
        echo "Authenticating user with ID: {$id}";
    }
}
