<?php
// src/Controller/CoeurController.php
namespace App\Controller;

use App\Entity\Coeur;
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
 * Envoi, consultation et retrait des coeurs entre profils.
 */
class CoeurController extends AbstractController
{
    /**
     * Le profil courant envoie un coeur au profil {id}.
     */
    #[Route('/profils/{id<\d+>}/coeur', name: 'coeur_envoyer', methods: ['POST'])]
    public function envoyer(int $id, Request $request, ProfilRepository $profilRepo, CoeurRepository $coeurRepo, EntityManagerInterface $em,): Response 
    {
        if (!$this->isCsrfTokenValid('coeur_envoyer_' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('mauvais CSRF');
        }
        $courant = $this->profilCourant($request, $profilRepo);
        if (!$courant) {
            $this->addFlash('error', "Choisissez d'abord un profil");

            return $this->redirectToRoute('demo_connexion');
        }
        $destinataire = $profilRepo->find($id);
        if (!$destinataire || !$destinataire->isActif()) {
            throw $this->createNotFoundException('profil non trouver');
        }
        if ($destinataire->getId() === $courant->getId()) {
            $this->addFlash('error', 'pas de coeur a soi-même');

            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }
        if ($coeurRepo->findOneBy(['emetteur' => $courant, 'destinataire' => $destinataire])) {
            $this->addFlash('error', 'coeur déjà envoyé');

            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }

        $coeur = new Coeur();
        $coeur->setEmetteur($courant);
        $coeur->setDestinataire($destinataire);
        try {
            $em->persist($coeur);
            $em->flush();
        } catch (UniqueConstraintViolationException) {
            $this->addFlash('error', 'coeur déjà envoyé');

            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }

        $inverse = $coeurRepo->findOneBy(['emetteur' => $destinataire, 'destinataire' => $courant]);
        if ($inverse) {
            $this->addFlash('success', "C'est un match avec " . $destinataire->getPseudo() . ' !');
        } else {
            $this->addFlash('success', 'Coeur envoyé à ' . $destinataire->getPseudo() . ' ');
        }

        return $this->redirectToRoute('profil_show', ['id' => $id]);
    }

    /**
     * Retrouve le profil courant à partir de l'identifiant conservé en session.
     */
    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;

        return ($profil && $profil->isActif()) ? $profil : null;
    }
    
    /**
     * mes coeurs, mes matchs, les coeurs envoyés et reçus
     */
    #[Route('/mes-coeurs', name: 'coeur_mes_coeurs', methods: ['GET'])]
    public function mesCoeurs(Request $request, ProfilRepository $profilRepo, CoeurRepository $coeurRepo): Response
    {
        $courant = $this->profilCourant($request, $profilRepo);
        if (!$courant) {
            $this->addFlash('error', "Choisissez d'abord un profil.");

            return $this->redirectToRoute('demo_connexion');
        }

        return $this->render('coeur/mes_coeurs.html.twig', [
            'matchs' => $coeurRepo->findMatchs($courant),
            'envoyes' => $coeurRepo->findBy(['emetteur' => $courant], ['dateEnvoi' => 'DESC']),
            'recus' => $coeurRepo->findBy(['destinataire' => $courant], ['dateEnvoi' => 'DESC']),
        ]);
    }

    /**
     * Retire un coeur envoyé. Si c'était match on le retire aussi.
     */
    #[Route('/coeurs/{id<\d+>}/retirer', name: 'coeur_retirer', methods: ['POST'])]
    public function retirer(int $id, Request $request, ProfilRepository $profilRepo, CoeurRepository $coeurRepo, EntityManagerInterface $em,): Response
    {
        if (!$this->isCsrfTokenValid('coeur_retirer_' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('mauvais CSRF');
        }
        $courant = $this->profilCourant($request, $profilRepo);
        if (!$courant) {
            $this->addFlash('error', "connectez-vous d'abord");

            return $this->redirectToRoute('demo_connexion');
        }
        $coeur = $coeurRepo->find($id);
        if (!$coeur) {
            throw $this->createNotFoundException('non trouvé');
        }
        if ($coeur->getEmetteur()->getId() !== $courant->getId()) {
            throw $this->createAccessDeniedException("coeur ne viens pas de vous");
        }

        $pseudo = $coeur->getDestinataire()->getPseudo();
        $em->remove($coeur);
        $em->flush();
        $this->addFlash('success', 'coeur retiré pour ' . $pseudo . '.');

        return $this->redirectToRoute('coeur_mes_coeurs');
    }
}
