<?php
// src/Controller/SujetController.php
namespace App\Controller;

use App\Service\TuteurProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class SujetController extends AbstractController
{
    #[Route('/sujets', name: 'sujet_index', methods: ['GET'])]
    public function index(Request $request, TuteurProvider $provider): Response
    {
        // On aplatit « tuteur -> étudiants -> sujet » en une seule liste de sujets
        $sujets = [];
        foreach ($provider->findAll() as $tuteur) {
            foreach ($tuteur['etudiants'] as $etudiant) {
                $sujets[] = [
                    'sujet' => $etudiant['sujet'],
                    'etudiant' => $etudiant['prenom'] . ' ' . $etudiant['nom'],
                    'tuteur' => $tuteur['prenom'] . ' ' . $tuteur['nom'],
                    'entreprise' => $tuteur['entreprise'],
                    'tuteur_id' => $tuteur['id'],
                ];
            }
        }

        $entreprises = array_values(array_unique(array_column($sujets, 'entreprise')));
        sort($entreprises);

        // Filtre par entreprise : une valeur vide signifie « toutes »
        $entreprise = trim((string) $request->query->get('entreprise', ''));
        if ($entreprise !== '') {
            $sujets = array_values(array_filter(
                $sujets,
                fn (array $s): bool => $s['entreprise'] === $entreprise
            ));
        }

        return $this->render('sujet/index.html.twig', [
            'sujets' => $sujets,
            'entreprises' => $entreprises,
            'entreprise' => $entreprise,
        ]);
    }
}
