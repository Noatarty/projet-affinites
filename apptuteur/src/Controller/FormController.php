<?php
// src/Controller/FormController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class FormController extends AbstractController
{
    public const CIVILITES = ['M' => 'M.', 'Mme' => 'Mme'];

    public const SECTEURS = [
        'banque' => 'Banque / Assurance',
        'industrie' => 'Industrie',
        'sante' => 'Santé',
        'numerique' => 'Services numériques',
        'administration' => 'Administration',
    ];

    public const COMPETENCES = [
        'web' => 'Développement web',
        'java' => 'Java',
        'devops' => 'DevOps',
        'cyber' => 'Cybersécurité',
        'data' => 'Data / IA',
    ];

    public const LANGUES = [
        'fr' => 'Français',
        'en' => 'Anglais',
        'es' => 'Espagnol',
        'de' => 'Allemand',
        'br' => 'Breton',
    ];

    private const TUTEURS_RECHERCHE = [
        ['nom' => 'Johnson', 'prenom' => 'Paul',
         'competences' => ['java', 'devops'], 'langues' => ['fr', 'en']],
        ['nom' => 'Walberg', 'prenom' => 'Mark',
         'competences' => ['web', 'cyber'], 'langues' => ['en']],
        ['nom' => 'Le Gall', 'prenom' => 'Maëlle',
         'competences' => ['data', 'java', 'cyber'], 'langues' => ['fr', 'br', 'en']],
    ];

    #[Route('/tuteur/nouveau', name: 'tuteur_nouveau', methods: ['GET'])]
    public function nouveau(): Response
    {
        return $this->afficherFormulaire([], []);
    }

    /**
     * Traite le formulaire : valide les données, puis soit réaffiche le
     * formulaire avec les erreurs, soit enregistre un message flash et redirige.
     */
    #[Route('/tuteur/enregistrer', name: 'tuteur_enregistrer', methods: ['POST'])]
    public function enregistrer(Request $request): Response
    {
        $saisie = $request->request;

        $valeurs = [
            'nom' => trim((string) $saisie->get('nom', '')),
            'prenom' => trim((string) $saisie->get('prenom', '')),
            'email' => trim((string) $saisie->get('email', '')),
            'civilite' => (string) $saisie->get('civilite', ''),
            'secteur' => (string) $saisie->get('secteur', ''),
            // all() renvoie toujours un tableau (vide si aucune case n'est cochée)
            'competences' => $saisie->all('competences'),
            'langues' => $saisie->all('langues'),
            'max_stagiaires' => trim((string) $saisie->get('max_stagiaires', '')),
            'disponibilite' => trim((string) $saisie->get('disponibilite', '')),
            'commentaire' => trim((string) $saisie->get('commentaire', '')),
        ];

        // Un message par règle non respectée
        $erreurs = [];

        if ($valeurs['nom'] === '') {
            $erreurs[] = 'Le nom est obligatoire.';
        }
        if ($valeurs['prenom'] === '') {
            $erreurs[] = 'Le prénom est obligatoire.';
        }
        if (!filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = "L'adresse email n'est pas valide.";
        }
        if (!array_key_exists($valeurs['civilite'], self::CIVILITES)) {
            $erreurs[] = 'Choisissez une civilité.';
        }
        if (!array_key_exists($valeurs['secteur'], self::SECTEURS)) {
            $erreurs[] = "Choisissez un secteur d'activité.";
        }
        if (count($valeurs['competences']) === 0) {
            $erreurs[] = 'Cochez au moins une compétence.';
        } elseif (array_diff($valeurs['competences'], array_keys(self::COMPETENCES)) !== []) {
            // Le navigateur ne peut envoyer que des valeurs proposées, mais une requête peut être modifiée
            $erreurs[] = 'Une compétence reçue ne fait pas partie de la liste autorisée.';
        }
        if (array_diff($valeurs['langues'], array_keys(self::LANGUES)) !== []) {
            $erreurs[] = 'Une langue reçue ne fait pas partie de la liste autorisée.';
        }

        // Le nombre arrive sous forme de chaîne : on contrôle que c'est un entier entre 1 et 5
        $nombre = filter_var(
            $valeurs['max_stagiaires'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 5]]
        );
        if ($nombre === false) {
            $erreurs[] = 'Le nombre de stagiaires doit être un entier entre 1 et 5.';
        }

        if ($erreurs !== []) {
            return $this->afficherFormulaire($valeurs, $erreurs);
        }

        $this->addFlash('success', sprintf(
            'Le tuteur %s %s a bien été enregistré.',
            $valeurs['prenom'],
            $valeurs['nom']
        ));

        return $this->redirectToRoute('tuteur_index');
    }

    /**
     * Affiche le formulaire de recherche de tuteurs.
     */
    #[Route('/search_tuteur', name: 'tuteur_recherche', methods: ['GET'])]
    public function rechercher(): Response
    {
        return $this->render('form/recherche.html.twig', [
            'competences' => self::COMPETENCES,
            'langues' => self::LANGUES,
            'criteres' => [],
            'resultats' => null,
        ]);
    }

    /**
     * Traite la recherche.
     */
    #[Route('/search_tuteur/resultats', name: 'tuteur_verifier', methods: ['GET'])]
    public function verify(Request $request): Response
    {
        $nom = trim((string) $request->query->get('nom', ''));
        $competences = $request->query->all('competences');
        $langues = $request->query->all('langues');

        $resultats = [];
        foreach (self::TUTEURS_RECHERCHE as $tuteur) {
            // Un critère laissé vide ne filtre rien
            if ($nom !== '' && stripos($tuteur['nom'], $nom) === false) {
                continue;
            }
            // Le tuteur doit posséder toutes les compétences cochées
            if ($competences !== [] && array_diff($competences, $tuteur['competences']) !== []) {
                continue;
            }
            // Le tuteur doit parler au moins une des langues sélectionnées
            if ($langues !== [] && array_intersect($langues, $tuteur['langues']) === []) {
                continue;
            }
            $resultats[] = $tuteur;
        }

        return $this->render('form/recherche.html.twig', [
            'competences' => self::COMPETENCES,
            'langues' => self::LANGUES,
            'criteres' => ['nom' => $nom, 'competences' => $competences, 'langues' => $langues],
            'resultats' => $resultats,
        ]);
    }

    /**
     * Rendu de la page du formulaire d'inscription (utilisée par nouveau() et enregistrer()).
     *
     * @param array<string, mixed> $valeurs valeurs déjà saisies, pour pré-remplir le formulaire
     * @param string[]             $erreurs messages d'erreur à afficher en haut de page
     */
    private function afficherFormulaire(array $valeurs, array $erreurs): Response
    {
        return $this->render('form/nouveau.html.twig', [
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'civilites' => self::CIVILITES,
            'secteurs' => self::SECTEURS,
            'competences' => self::COMPETENCES,
            'langues' => self::LANGUES,
        ]);
    }
}
