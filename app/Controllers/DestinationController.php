<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Destination;

class DestinationController extends Controller
{
    public function index(): void
    {
        try {
            $destinations = Destination::toutes();
        } catch (\PDOException $e) {
            error_log('Destinations : ' . $e->getMessage());
            (new ErrorController())->erreur($e->getMessage());
            return;
        }
        $this->view('destination/index', compact('destinations'), ['title' => 'Destinations - Click & Go', 'active' => 'destinations']);
    }
}
