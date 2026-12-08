<?php
namespace App\Controllers;

use App\Core\Controller;

class HomeController extends Controller
{
    public function index(): void
    {
        // Les animations de l'accueil restent intégrées à la page (home/head.php et home/foot.php)
        $this->view('home/accueil', [], ['title' => 'Click & Go - Accueil', 'active' => 'accueil', 'head' => 'home/head', 'foot' => 'home/foot']);
    }
}
