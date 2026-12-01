<?php
namespace App\Core;

class Controller {
    public function view($view, $data = []) {
        require_once __DIR__ . '/../views/' . $view . '.php';
    }

    public function model($model) {
        $modelClass = '\\App\\Models\\' . $model;
        return new $modelClass;
    }
}
