<?php
namespace App\Core;

/** Associe une adresse (/offres/P010) à une méthode de contrôleur (RechercheController@show). */
class Router
{
    private array $routes = [];

    public function get(string $chemin, string $action): void  { $this->ajouter('GET', $chemin, $action); }
    public function post(string $chemin, string $action): void { $this->ajouter('POST', $chemin, $action); }

    private function ajouter(string $methode, string $chemin, string $action): void
    {
        $motif = preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', '/' . trim($chemin, '/'));
        $this->routes[] = [$methode, '#^' . $motif . '/?$#', $action];
    }

    public function dispatch(string $methode, string $uri): void
    {
        $chemin = '/' . current_path();
        foreach ($this->routes as [$m, $motif, $action]) {
            if ($m === $methode && preg_match($motif, $chemin, $trouve)) {
                [$classe, $methodeCtrl] = explode('@', $action);
                $classe = 'App\\Controllers\\' . $classe;
                $params = array_values(array_filter($trouve, 'is_string', ARRAY_FILTER_USE_KEY));
                (new $classe())->$methodeCtrl(...$params);
                return;
            }
        }
        http_response_code(404);
        (new \App\Controllers\ErrorController())->notFound();
    }
}
