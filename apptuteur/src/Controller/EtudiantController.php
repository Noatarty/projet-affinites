<?php
// src/Controller/EtudiantController.php
namespace App\Controller;

use App\Service\TuteurProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Liste de tous les étudiants avec leur tuteur et leur sujet.
 */
class EtudiantController extends AbstractController
{
    #[Route('/etudiants', name: 'etudiant_index', methods: ['GET'])]
    public function index(TuteurProvider $provider): Response
    {
        $etudiants = [];
        foreach ($provider->findAll() as $tuteur) {
            foreach ($tuteur['etudiants'] as $etudiant) {
                $etudiants[] = [
                    'nom' => $etudiant['nom'],
                    'prenom' => $etudiant['prenom'],
                    'sujet' => $etudiant['sujet'],
                    'tuteur' => $tuteur['prenom'] . ' ' . $tuteur['nom'],
                    'tuteur_id' => $tuteur['id'],
                ];
            }
        }

        return $this->render('etudiant/index.html.twig', [
            'etudiants' => $etudiants,
        ]);
    }
}
