<?php
// src/Command/ChargerProfilsCommand.php
namespace App\Command;

use App\Entity\Profil;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Charge un jeu de profils fictifs (tous majeurs) pour la démonstration.
 * La commande peut être relancée à volonté : un pseudo déjà présent n'est pas recréé.
 * Elle remplace une route GET qui modifierait la base.
 */
#[AsCommand(
    name: 'app:charger-profils',
    description: 'Charge des profils de démonstration (sans doublon)',
)]
class ChargerProfilsCommand extends Command
{
    /** pseudo, date de naissance, ville, description générer par IA */
    private const DONNEES = [
        ['Lune29',     '1998-05-12', 'Brest',   'Cinéma et randonnée.'],
        ['Pixel35',    '1995-11-03', 'Rennes',  'Jeux et cuisine.'],
        ['Maree29',    '2000-02-18', 'Brest',   'Musique et voile.'],
        ['Escapade',   '1993-08-21', 'Quimper', 'Voyages et lecture.'],
        ['Aurore22',   '2001-03-09', 'Quimper', 'Photo et balades en bord de mer.'],
        ['Galet29',    '1989-07-30', 'Brest',   'Pêche, bricolage et bons petits plats.'],
        ['Brume35',    '1997-01-25', 'Rennes',  'Théâtre, concerts et café le dimanche.'],
        ['Korrigan',   '1991-10-14', 'Rennes',  'Contes bretons, jeux de société et crêpes.'],
        ['Ouessant',   '1985-04-02', 'Brest',   'Randonnées côtières et astronomie.'],
        ['Bigoudene',  '1996-09-17', 'Quimper', "Danse, broderie et festivals d'été."],
        ['Sillage',    '2003-12-05', 'Rennes',  'Informatique, séries et vélo.'],
        ['Embrun',     '1979-06-08', 'Quimper', 'Cuisine, jardinage et lecture.'],
    ];

    public function __construct(private EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $repo = $this->em->getRepository(Profil::class);
        $ajoutes = 0;

        foreach (self::DONNEES as [$pseudo, $date, $ville, $description]) {
            // si pseudo déjà en base : on passe au suivant
            if ($repo->findOneBy(['pseudo' => $pseudo])) {
                continue;
            }

            $profil = new Profil();
            $profil->setPseudo($pseudo);
            $profil->setDateNaissance(new \DateTimeImmutable($date));
            $profil->setVille($ville);
            $profil->setDescription($description);
            $this->em->persist($profil);
            ++$ajoutes;
        }
        $this->em->flush();
        $output->writeln(sprintf('Profils enregistrés : %d nouveau(x), %d déjà présent(s).', $ajoutes, count(self::DONNEES) - $ajoutes));

        return Command::SUCCESS;
    }
}
