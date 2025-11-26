<?php

class Router {

    private array $routes = [];
    private string $url;
    private string $method;

    public function get(string $path, string $handle): void {
        $this->routes['GET'][] = ['path' => $path, 'handle' => $handle];
    }

    public function post(string $path, string $handle): void {
        $this->routes['POST'][] = ['path' => $path, 'handle' => $handle];
    }

    public function run(): void {
        $this->url = $this->parseUrl();
        $this->method = $_SERVER['REQUEST_METHOD'];
        
        if (!isset($this->routes[$this->method])) {
            $this->notFound();
            return;
        }
        
        foreach($this->routes[$this->method] as $route) {
            $params = $this->matchRoute($route['path'], $this->url);
            if($params !== false) {
                $this->execute($route['handle'], $params);
                return;
            }
        }
        
        $this->notFound();
    }

    private function parseUrl(): string {
        $url = $_SERVER['REQUEST_URI'] ?? '/';
        // Remove query string
        $url = parse_url($url, PHP_URL_PATH);
        // Remove trailing slash (exceto para a raiz)
        return $url !== '/' ? rtrim($url, '/') : $url;
    }

    private function matchRoute(string $pattern, string $url): array|false {
        // Converte padrão de rota em regex
        // /user/{id} -> /user/([^/]+)
        // /post/{id}/comment/{comment_id} -> /post/([^/]+)/comment/([^/]+)
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '([^/]+)', $pattern);
        $pattern = '#^' . $pattern . '$#';
        
        if (preg_match($pattern, $url, $matches)) {
            // Remove o primeiro elemento (match completo)
            array_shift($matches);
            return $matches;
        }
        
        return false;
    }

    private function execute(string $handle, array $params = []): void {
        [$controller, $action] = explode(':', $handle);
        
        // Converte o nome do controller para o formato de classe (ex: login -> LoginController)
        $controllerClass = ucfirst($controller) . 'Controller';
        $controllerFile = __DIR__ . '/../controllers/' . $controllerClass . '.php';
        
        // Verifica se o arquivo do controller existe
        if (!file_exists($controllerFile)) {
            http_response_code(500);
            echo "Controller não encontrado: {$controllerClass}";
            return;
        }
        
        // Carrega o arquivo do controller
        require_once $controllerFile;
        
        // Verifica se a classe existe
        if (!class_exists($controllerClass)) {
            http_response_code(500);
            echo "Classe não encontrada: {$controllerClass}";
            return;
        }
        
        // Instancia o controller
        $controllerInstance = new $controllerClass();
        
        // Verifica se o método existe
        if (!method_exists($controllerInstance, $action)) {
            http_response_code(500);
            echo "Método não encontrado: {$action} em {$controllerClass}";
            return;
        }
        
        // Executa o método do controller com os parâmetros
        call_user_func_array([$controllerInstance, $action], $params);
    }

    private function notFound(): void {
        http_response_code(404);
        echo "404 - Rota não encontrada";
    }
}