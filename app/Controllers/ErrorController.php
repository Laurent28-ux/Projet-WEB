<?php
namespace App\Controllers;

use App\Core\Controller;

class ErrorController extends Controller
{
    public function notFound(string $message = "Cette page n'existe pas ou n'est plus disponible."): void
    {
        http_response_code(404);
        $this->view('errors/404', ['message' => $message], ['title' => 'Page introuvable - Click & Go']);
    }

    /** Erreur technique (base de données injoignable, fichier de config manquant...). */
    public function erreur(string $detail = ''): void
    {
        $this->view('errors/message', ['titre' => 'Oups, un souci technique', 'message' => "Un problème est survenu. Réessayez dans un instant.", 'detail' => $detail],
            ['title' => 'Erreur - Click & Go']);
    }

    /** Message simple (document indisponible, accès refusé...). */
    public function message(string $message): void
    {
        $this->view('errors/message', ['titre' => $message, 'message' => '', 'detail' => ''],
            ['title' => 'Click & Go', 'navbar' => false, 'footer' => false, 'site_css' => false, 'styles' => ['css/document.css']]);
    }
}
