<?php
namespace App\Core;

class App {
    protected $controller = 'Miner';
    protected $method = 'index';
    protected $params = [];

    public function __construct() {
        $url = $this->parseURL();

        if (isset($url[0])) {
            $candidate = ucfirst(strtolower($url[0]));
            $controllerPath = __DIR__ . '/../Controllers/' . $candidate . '.php';
            if (file_exists($controllerPath)) {
                $this->controller = $candidate;
                unset($url[0]);
            }
        }

        $controllerClass = '\\App\\Controllers\\' . $this->controller;
        $this->controller = new $controllerClass;

        if (isset($url[1]) && method_exists($this->controller, $url[1])) {
            $this->method = $url[1];
            unset($url[1]);
        }

        if (!empty($url)) {
            $this->params = array_values($url);
        }

        call_user_func_array([$this->controller, $this->method], $this->params);
    }

    public function parseURL() {
        if (isset($_GET['url'])) {
            $url = rtrim($_GET['url'], '/');
            $url = filter_var($url, FILTER_SANITIZE_URL);
            return explode('/', $url);
        }
        return [];
    }
}
