<?php
// src/Repository/ProfilRepository.php
namespace App\Repository;

use App\Entity\Profil;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\DBAL\Types\Types;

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

    /**
     * Profils actifs hors exclus, filtrés par ville et par âge (null ou vide = aucun filtre).
     * @return Profil[]
     */
    public function decouvrir(array $exclus, string $ville, ?int $ageMin, ?int $ageMax): array
    {
        $aujourdhui = new \DateTimeImmutable('today');

        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.actif = :actif')
            ->setParameter('actif', true)
            ->andWhere('p.id NOT IN (:exclus)')
            ->setParameter('exclus', $exclus)
            ->orderBy('p.dateInscription', 'DESC');

        if ($ville !== '') {
            // Même filtre que dans rechercher()
            $qb->andWhere('p.ville = :ville')
               ->setParameter('ville', $ville);
        }

        if ($ageMin !== null) {
            // âge >= ageMin : né au plus tard il y a ageMin ans
            $qb->andWhere('p.dateNaissance <= :neAvant')
               ->setParameter('neAvant', $aujourdhui->modify("-{$ageMin} years"),
                                Types::DATE_IMMUTABLE);
        }

        if ($ageMax !== null) {
            // âge <= ageMax <=> né strictement après (aujourd'hui - (ageMax + 1) ans)
            $age = $ageMax + 1;
            $qb->andWhere('p.dateNaissance > :neApres')
               ->setParameter('neApres', $aujourdhui->modify("-{$age} years"),
                                Types::DATE_IMMUTABLE);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Nombre de profils actifs par ville.
     */
    public function compterParVille(): array
    {
        return $this->createQueryBuilder('p')
            ->select('p.ville AS ville, COUNT(p.id) AS nombre')
            ->andWhere('p.actif = :actif')
            ->setParameter('actif', true)
            ->groupBy('p.ville')
            ->orderBy('nombre', 'DESC')
            ->getQuery()
            ->getArrayResult();
    }
}
