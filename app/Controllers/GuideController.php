<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Guide;

/** Pages « Guides et conseils » : liste (/guides) et article (/guides/{id}). */
class GuideController extends Controller
{
    public function index(): void
    {
        $this->view('guides/index', [
            'guideUne'   => Guide::aLaUne(),
            'guides'     => Guide::tous(),
            'categories' => Guide::categories(),
            'faq'        => Guide::faq(),
        ], [
            'title' => 'Click & Go - Guides et conseils', 'active' => 'guides',
            'site_css' => false, 'styles' => ['css/guides.css'], 'scripts' => ['js/guides.js'],
        ]);
    }

    public function show(string $id): void
    {
        $guide = Guide::trouver($id);
        if ($guide === null) {
            (new ErrorController())->notFound("Ce guide n'existe pas : le lien est peut-être incorrect ou le guide a été déplacé.");
            return;
        }

        $this->view('guides/show', [
            'guide'       => $guide,
            'suggestions' => Guide::suggestions($id),
        ], [
            'title' => $guide['titre'] . ' - Click & Go', 'active' => 'guides',
            'site_css' => false, 'styles' => ['css/guides.css'], 'scripts' => ['js/guide.js'],
        ]);
    }
}
