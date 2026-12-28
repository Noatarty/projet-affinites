<?php
// src/Controller/StatistiqueController.php
namespace App\Controller;

use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Page de statistiques.
 */
class StatistiqueController extends AbstractController
{
    #[Route('/statistiques', name: 'stats_index', methods: ['GET'])]
    public function index(ProfilRepository $profilRepo, CoeurRepository $coeurRepo): Response
    {
        return $this->render('statistiques/index.html.twig', [
            'nbProfils' => $profilRepo->count(['actif' => true]),
            'nbCoeurs' => $coeurRepo->count([]),
            'parVille' => $profilRepo->compterParVille(),
            'plusAimes' => $coeurRepo->lesPlusAimes(),
        ]);
    }
}
