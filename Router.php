<?php

namespace Core;

class Router {
    protected $routes = [];
    protected $csrfExemptRoutes = ['api/callback'];

    public function add($route, $controller, $action) {
        $this->routes[$route] = ['controller' => $controller, 'action' => $action];
    }

    public function dispatch($url) {
        $url = trim($url, '/');

        if (array_key_exists($url, $this->routes)) {
            // Enforce CSRF on all POST requests except authenticated machine-to-machine webhooks
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !in_array($url, $this->csrfExemptRoutes, true)) {
                CSRF::validateRequest();
            }

            $controllerName = "\\App\\Controllers\\" . $this->routes[$url]['controller'];
            $action = $this->routes[$url]['action'];

            if (class_exists($controllerName)) {
                $controller = new $controllerName();
                if (method_exists($controller, $action)) {
                    $controller->$action();
                } else {
                    http_response_code(500);
                    error_log("Action $action not found in $controllerName");
                    echo "Internal Server Error";
                }
            } else {
                http_response_code(500);
                error_log("Controller $controllerName not found");
                echo "Internal Server Error";
            }
        } else {
            http_response_code(404);
            echo "404 Not Found";
        }
    }
}
