<?php
// src/Repository/ProfilRepository.php
namespace App\Repository;

use App\Entity\Profil;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Requêtes sur les profils.
 * @extends ServiceEntityRepository<Profil>
 */
class ProfilRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Profil::class);
    }

    /**
     * Recherche les profils actifs par ville (égalité) et par pseudo (contient).
     * Une valeur vide signifie « aucun filtre » ; les deux critères se cumulent.
     *
     * @return Profil[]
     */
    public function rechercher(string $ville, string $pseudo): array
    {
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.actif = :actif')
            ->setParameter('actif', true)
            ->orderBy('p.pseudo', 'ASC');

        if ($ville !== '') {
            $qb->andWhere('p.ville = :ville')
               ->setParameter('ville', $ville);
        }

        if ($pseudo !== '') {
            $qb->andWhere('p.pseudo LIKE :pseudo')
               ->setParameter('pseudo', '%' . $pseudo . '%');
        }

        return $qb->getQuery()->getResult();
    }
}
