<?php
// src/Controller/ProfilController.php
namespace App\Controller;

use App\Entity\Profil;
use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Gestion des profils : liste avec recherche, fiche, création et modification.
 */
class ProfilController extends AbstractController
{
    /**
     * Liste des profils actifs, avec recherche par ville et par pseudo.
     */
    #[Route('/profils', name: 'profil_index', methods: ['GET'])]
    public function index(Request $request, ProfilRepository $repo): Response
    {
        $ville = trim((string) $request->query->get('ville', ''));
        $pseudo = trim((string) $request->query->get('pseudo', ''));

        return $this->render('profil/index.html.twig', [
            'profils' => $repo->rechercher($ville, $pseudo),
            // Les critères sont renvoyés à la vue pour rester affichés après la recherche
            'ville' => $ville,
            'pseudo' => $pseudo,
        ]);
    }

    /**
     * Fiche d'un profil. La contrainte <\d+> évite le conflit avec /profils/nouveau.
     */
    #[Route('/profils/{id<\d+>}', name: 'profil_show', methods: ['GET'])]
    public function show(int $id, Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo): Response
    {
        $profil = $repo->find($id);
        if (!$profil) {
            throw $this->createNotFoundException('Profil introuvable');
        }
        $courant = $this->profilCourant($request, $repo);
        // Etat relation entre courant et destinataire
        $envoye = false;
        $recu = false;
        if ($courant && $courant->getId() !== $profil->getId()) {
            $envoye = $coeurRepo->findOneBy(['emetteur' => $courant, 'destinataire' => $profil]) !== null;
            $recu = $coeurRepo->findOneBy(['emetteur' => $profil, 'destinataire' => $courant]) !== null;
        }

        return $this->render('profil/show.html.twig', [
            'profil' => $profil,
            'courant' => $courant,
            'envoye' => $envoye,
            'recu' => $recu,
            'match' => $envoye && $recu,
        ]);
    }

    /**
     * Création d'un profil : GET affiche le formulaire, POST le traite.
     */
    #[Route('/profils/nouveau', name: 'profil_nouveau', methods: ['GET', 'POST'])]
    public function nouveau(Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        $valeurs = [];
        $erreurs = [];

        if ($request->isMethod('POST')) {
            $this->verifierJeton('profil_nouveau', $request);

            $valeurs = $this->lireSaisie($request);
            [$erreurs, $dateNaissance] = $this->valider($valeurs, $repo);

            if ($erreurs === []) {
                $profil = new Profil();
                $this->remplir($profil, $valeurs, $dateNaissance);

                try {
                    $em->persist($profil);
                    $em->flush();

                    $this->addFlash('success', 'Le profil ' . $profil->getPseudo() . ' a bien été créé.');

                    // Redirection après le POST : recharger la page ne crée pas un second profil
                    return $this->redirectToRoute('profil_show', ['id' => $profil->getId()]);
                } catch (UniqueConstraintViolationException) {
                    $erreurs[] = 'Ce pseudo est déjà utilisé.';
                }
            }
        }

        return $this->render('profil/formulaire.html.twig', [
            'titre' => 'Nouveau profil',
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'action' => 'profil_nouveau',
            'parametres' => [],
            'token_id' => 'profil_nouveau',
        ]);
    }

    /**
     * Modification d'un profil existant : on modifie l'objet chargé, on ne crée pas de nouveau Profil.
     */
    #[Route('/profils/{id<\d+>}/modifier', name: 'profil_modifier', methods: ['GET', 'POST'])]
    public function modifier(int $id, Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        $profil = $repo->find($id);
        if (!$profil) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        // le formulaire est pré-rempli avec les valeurs actuelles du profil
        $valeurs = [
            'pseudo' => $profil->getPseudo(),
            'dateNaissance' => $profil->getDateNaissance()->format('Y-m-d'),
            'ville' => $profil->getVille(),
            'description' => $profil->getDescription(),
        ];
        $erreurs = [];
        $tokenId = 'profil_modifier_' . $id;

        if ($request->isMethod('POST')) {
            $this->verifierJeton($tokenId, $request);

            $valeurs = $this->lireSaisie($request);
            [$erreurs, $dateNaissance] = $this->valider($valeurs, $repo, $profil);

            if ($erreurs === []) {
                $this->remplir($profil, $valeurs, $dateNaissance);

                try {
                    $em->flush();
                    $this->addFlash('success', 'Le profil ' . $profil->getPseudo() . ' a bien été modifié.');

                    return $this->redirectToRoute('profil_show', ['id' => $profil->getId()]);
                } catch (UniqueConstraintViolationException) {
                    $erreurs[] = 'Ce pseudo est déjà utilisé.';
                }
            }
        }

        return $this->render('profil/formulaire.html.twig', [
            'titre' => 'Modifier le profil ' . $profil->getPseudo(),
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'action' => 'profil_modifier',
            'parametres' => ['id' => $id],
            'token_id' => $tokenId,
        ]);
    }

    /**
     * Refuse la requête si le jeton CSRF du formulaire est absent ou incorrect.
     */
    private function verifierJeton(string $idJeton, Request $request): void
    {
        if (!$this->isCsrfTokenValid($idJeton, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }
    }

    /**
     * Récupère les quatre champs du formulaire, sans les espaces superflus.
     *
     * @return array{pseudo: string, dateNaissance: string, ville: string, description: string}
     */
    private function lireSaisie(Request $request): array
    {
        return [
            'pseudo' => trim((string) $request->request->get('pseudo', '')),
            'dateNaissance' => trim((string) $request->request->get('dateNaissance', '')),
            'ville' => trim((string) $request->request->get('ville', '')),
            'description' => trim((string) $request->request->get('description', '')),
        ];
    }

    /**
     * Valide la saisie côté serveur.
     *
     * @param Profil|null $courant profil en cours de modification : son propre pseudo reste autorisé
     *
     * @return array{0: string[], 1: \DateTimeImmutable|null} les messages d'erreur et la date de naissance lue
     */
    private function valider(array $valeurs, ProfilRepository $repo, ?Profil $courant = null): array
    {
        $erreurs = [];

        if ($valeurs['pseudo'] === '' || mb_strlen($valeurs['pseudo']) > 50) {
            $erreurs[] = 'Le pseudo est obligatoire (50 caractères au maximum).';
        } else {
            $existant = $repo->findOneBy(['pseudo' => $valeurs['pseudo']]);
            if ($existant && (!$courant || $existant->getId() !== $courant->getId())) {
                $erreurs[] = 'Ce pseudo est déjà utilisé.';
            }
        }

        if ($valeurs['ville'] === '' || mb_strlen($valeurs['ville']) > 100) {
            $erreurs[] = 'La ville est obligatoire (100 caractères au maximum).';
        }

        if ($valeurs['description'] === '') {
            $erreurs[] = 'La présentation est obligatoire.';
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeurs['dateNaissance']);
        if (!$date || $date->format('Y-m-d') !== $valeurs['dateNaissance']) {
            $erreurs[] = 'La date de naissance est invalide.';
            $date = null;
        } else {
            $aujourdhui = new \DateTimeImmutable('today');
            if ($date > $aujourdhui) {
                $erreurs[] = 'La date de naissance ne peut pas être dans le futur.';
            } elseif ($date > $aujourdhui->modify('-18 years')) {
                $erreurs[] = 'Il faut avoir au moins 18 ans.';
            }
        }

        return [$erreurs, $date];
    }

    /**
     * Copie les valeurs validées dans l'entité.
     */
    private function remplir(Profil $profil, array $valeurs, \DateTimeImmutable $dateNaissance): void
    {
        $profil->setPseudo($valeurs['pseudo']);
        $profil->setDateNaissance($dateNaissance);
        $profil->setVille($valeurs['ville']);
        $profil->setDescription($valeurs['description']);
    }

    /**
     * Retrouve le profil courant à partir de l'identifiant en session.
     */
    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;

        return ($profil && $profil->isActif()) ? $profil : null;
    }

    /**
     * Profils à découvrir : ni soi-même, ni ceux qui ont déjà reçu un coeur.
     */
    #[Route('/decouvrir', name: 'profil_decouvrir', methods: ['GET'])]
    public function decouvrir(Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo): Response
    {
        $courant = $this->profilCourant($request, $repo);
        if (!$courant) {
            $this->addFlash('error', "Connectez vous d'abord");

            return $this->redirectToRoute('demo_connexion');
        }
        $ville = trim((string) $request->query->get('ville', ''));
        $saisieMin = trim((string) $request->query->get('ageMin', ''));
        $saisieMax = trim((string) $request->query->get('ageMax', ''));
        $ageMin = $this->lireAge($saisieMin);
        $ageMax = $this->lireAge($saisieMax);
        $profils = [];
        $erreur = null;
        if ($ageMin !== null && $ageMax !== null && $ageMin > $ageMax) {
            $erreur = "Age incorrect";
        } else {
            // La liste contient au moins l'identifiant courant
            $exclus = [$courant->getId()];
            foreach ($coeurRepo->findBy(['emetteur' => $courant]) as $coeur) {
                $exclus[] = $coeur->getDestinataire()->getId();
            }
            $profils = $repo->decouvrir($exclus, $ville, $ageMin, $ageMax);
        }

        return $this->render('profil/decouvrir.html.twig', [
            'profils' => $profils,
            'erreur' => $erreur,
            'ville' => $ville,
            'ageMin' => $saisieMin,
            'ageMax' => $saisieMax,
        ]);
    }

    /**
     * Convertit une saisie en int return null si la saisie est vide, not int ou > 3 chiffres.
     */
    private function lireAge(string $saisie): ?int
    {
        if ($saisie === '') {
            return null;
        }
        if (strlen($saisie) > 3) {
            return null;
        }
        for ($i = 0; $i < strlen($saisie); $i++) {
            $car = $saisie[$i];
            if ($car < '0' || $car > '9') {
                return null;
            }
        }

        return (int) $saisie;
    }
}
