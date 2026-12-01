<?php
namespace App\Core;

/** Classe mère des contrôleurs : affichage des vues, redirections, contrôle d'accès. */
abstract class Controller
{
    /**
     * Affiche une vue (app/Views/<vue>.php) dans le gabarit du site.
     * Options : navbar, footer, site_css (style.css du site), styles[], scripts[], head, foot, fonts, fa, title, active.
     */
    protected function view(string $vue, array $data = [], array $opts = []): void
    {
        $opts += [
            'title' => 'Click & Go', 'navbar' => true, 'footer' => true, 'site_css' => true, 'active' => '',
            'styles' => [], 'scripts' => [], 'head' => null, 'foot' => null, 'fa' => false,
            'fonts' => 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600&display=swap',
        ];
        extract($data, EXTR_SKIP);
        $dossier = APP_PATH . '/Views/';
        require $dossier . 'layouts/header.php';
        if ($opts['navbar']) { require $dossier . 'layouts/navbar.php'; }
        require $dossier . $vue . '.php';
        require $dossier . 'layouts/footer.php';
    }

    protected function redirect(string $chemin): void
    {
        header('Location: ' . url($chemin));
        exit();
    }

    /** Page à rejoindre après la connexion (chemins du site uniquement, ex. reserver/P010). */
    protected function redirectParam(): string
    {
        $r = (string)($_POST['redirect'] ?? $_GET['redirect'] ?? '');
        return preg_match('#^[A-Za-z0-9/_-]+$#', $r) ? $r : '';
    }

    protected function requireClient(): array
    {
        $u = auth_user();
        if (!$u) { $this->redirect('login?redirect=' . urlencode(current_path())); }
        if ($u['role'] === 'admin') { $this->redirect('admin'); }
        return $u;
    }

    protected function requireAdmin(): array
    {
        $u = auth_user();
        if (!$u) { $this->redirect('login'); }
        if ($u['role'] !== 'admin') { $this->redirect('espace'); }
        return $u;
    }
}
