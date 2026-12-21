<?php
// src/Controller/MainController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MainController extends AbstractController
{
    /**
     * Page d'accueil : on redirige vers la liste des profils.
     */
    #[Route('/', name: 'accueil')]
    public function accueil(): Response
    {
        return $this->redirectToRoute('profil_index');
    }

    #[Route('/index', name: 'index')]
    public function index(): Response
    {
        return new Response('<html><body>Votre première page</body></html>');
    }

    /**
     * Route paramétrable : /bonjour/John. Sans paramètre, le nom vaut « Inconnu ».
     */
    #[Route('/bonjour/{nom}', name: 'bonjour', defaults: ['nom' => 'Inconnu'])]
    public function indexbis(string $nom): Response
    {
        return $this->render('main/bonjour.html.twig', [
            'nom' => $nom,
        ]);
    }

    /**
     * Pas d'attribut #[Route] ici : la route « calcul » est déclarée dans config/routes.yaml.
     * La contrainte (nombre de 0 à 100) est définie dans le fichier YAML.
     */
    public function indexter(int $nombre): Response
    {
        return new Response(sprintf(
            '<html><body>Le double de %d est %d.</body></html>',
            $nombre,
            $nombre * 2
        ));
    }
}
