<?php
// src/Controller/TuteurController.php
namespace App\Controller;

use App\Service\TuteurProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class TuteurController extends AbstractController
{
    /* Colonnes sur lesquelles le tri est autorisé. */
    private const COLONNES_TRIABLES = ['nom', 'entreprise', 'nb_etudiants'];

    #[Route('/tuteurs', name: 'tuteur_index', methods: ['GET'])]
    public function index(Request $request, TuteurProvider $provider): Response
    {
        $tuteurs = $provider->findAll();

        // Le contrôleur trie, la vue ne fait qu'afficher des liens.
        // Une valeur inconnue (?sort=motdepasse, ?dir=n'importe quoi) retombe sur la valeur par défaut.
        $sort = (string) $request->query->get('sort', 'nom');
        if (!in_array($sort, self::COLONNES_TRIABLES, true)) {
            $sort = 'nom';
        }
        $dir = $request->query->get('dir') === 'desc' ? 'desc' : 'asc';

        usort($tuteurs, function (array $a, array $b) use ($sort, $dir): int {
            $va = $sort === 'nb_etudiants' ? count($a['etudiants']) : $a[$sort];
            $vb = $sort === 'nb_etudiants' ? count($b['etudiants']) : $b[$sort];
            $comparaison = is_int($va) ? $va <=> $vb : strcasecmp($va, $vb);

            return $dir === 'desc' ? -$comparaison : $comparaison;
        });

        // Deux présentations de la même liste : tableau (par défaut) ou cartes
        $vue = $request->query->get('vue') === 'cartes' ? 'cartes' : 'tableau';

        return $this->render('tuteur/index.html.twig', [
            'tuteurs' => $tuteurs,
            'sort' => $sort,
            'dir' => $dir,
            'vue' => $vue,
            'libelles' => FormController::COMPETENCES,
        ]);
    }

    #[Route('/tuteurs/{id<\d+>}', name: 'tuteur_show', methods: ['GET'])]
    public function show(int $id, TuteurProvider $provider): Response
    {
        $tuteur = $provider->find($id);
        if ($tuteur === null) {
            throw $this->createNotFoundException('Tuteur introuvable');
        }

        return $this->render('tuteur/show.html.twig', [
            'tuteur' => $tuteur,
            'libelles' => FormController::COMPETENCES,
        ]);
    }
}
