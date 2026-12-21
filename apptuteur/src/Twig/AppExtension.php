<?php
// src/Twig/AppExtension.php
namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Filtres Twig :
 *  - {{ tuteur|initiales }}
 *  - {{ tuteur.telephone|tel }}
 */
class AppExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('initiales', [$this, 'initiales']),
            // is_safe : le résultat contient du HTML volontaire (<a>), Twig ne doit pas l'échapper.
            // En contrepartie, tel() échappe lui-même le numéro saisi.
            new TwigFilter('tel', [$this, 'tel'], ['is_safe' => ['html']]),
        ];
    }

    /**
     * Première lettre du prénom et du nom, en majuscules.
     *
     * @param array<string, string> $personne tableau avec les clés « prenom » et « nom »
     */
    public function initiales(array $personne): string
    {
        $prenom = mb_strtoupper(mb_substr($personne['prenom'] ?? '', 0, 1));
        $nom = mb_strtoupper(mb_substr($personne['nom'] ?? '', 0, 1));

        return $prenom . '. ' . $nom . '.';
    }

    /**
     * Transforme un numéro de téléphone en lien « tel: ». Un numéro vide donne un tiret.
     */
    public function tel(?string $numero): string
    {
        $numero = trim((string) $numero);
        if ($numero === '') {
            return '—';
        }

        // Dans le lien, on ne garde que les chiffres et le « + » ; à l'écran, le numéro est échappé
        $lien = preg_replace('/[^0-9+]/', '', $numero);

        return sprintf(
            '<a href="tel:%s">%s</a>',
            htmlspecialchars($lien, ENT_QUOTES),
            htmlspecialchars($numero, ENT_QUOTES)
        );
    }
}
