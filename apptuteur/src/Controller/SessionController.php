<?php
// src/Controller/SessionController.php
namespace App\Controller;

use App\Repository\ProfilRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * On choisit un profil dans une liste et son identifiant est gardé en session.
 */
class SessionController extends AbstractController
{
    /**
     * Liste des profils actifs.
     */
    #[Route('/demo/connexion', name: 'demo_connexion', methods: ['GET'])]
    public function connexion(ProfilRepository $repo): Response
    {
        return $this->render('demo/connexion.html.twig', [
            'profils' => $repo->findBy(['actif' => true], ['pseudo' => 'ASC']),
        ]);
    }

    /**
     * Enregistre le profil choisi en session. POST + jeton CSRF.
     */
    #[Route('/demo/connexion/{id<\d+>}', name: 'demo_choisir', methods: ['POST'])]
    public function choisir(int $id, Request $request, ProfilRepository $repo): Response
    {
        if (!$this->isCsrfTokenValid('demo_choisir', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        // Un profil absent ou désactivé ne peut pas devenir le profil courant
        $profil = $repo->find($id);
        if (!$profil || !$profil->isActif()) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        // On garde l'identifiant et le pseudo mais pas l'objet Profil.
        $session = $request->getSession();
        $session->set('profil_id', $profil->getId());
        $session->set('profil_pseudo', $profil->getPseudo());

        $this->addFlash('success', 'Vous naviguez en tant que ' . $profil->getPseudo() . '.');

        return $this->redirectToRoute('profil_index');
    }

    /**
     * Oublie le profil courant puis revient à la liste de choix.
     */
    #[Route('/demo/deconnexion', name: 'demo_deconnexion', methods: ['POST'])]
    public function deconnexion(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('demo_deconnexion', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        // on retire que nos deux clés.
        $session = $request->getSession();
        $session->remove('profil_id');
        $session->remove('profil_pseudo');

        $this->addFlash('success', 'Deconnecter du profil.');

        return $this->redirectToRoute('demo_connexion');
    }
}
