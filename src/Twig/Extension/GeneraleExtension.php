<?php
/**
 * Created by PhpStorm.
 * User: MohamedAli
 * Date: 21/04/2020
 * Time: 01:46
 */

namespace App\Twig\Extension;

use App\Controller\Generale\IndexController;
use App\Service\Generale;
use App\Service\WSCMS;
use App\Service\WSEspaceAffilie;
use App\Service\WSMaritime;
use App\Service\WSSejourHotel;
use App\Service\WSTransfert;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface as Session;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Twig\Extension\AbstractExtension;

class GeneraleExtension extends AbstractExtension
{
    /**
     * GeneraleExtension constructor.
     * @param $em
     * @param $sejourHotel
     * @param $cms
     * @param $maritime
     */
    public function __construct(EntityManagerInterface $em, WSSejourHotel $sejourHotel, WSCMS $cms, WSEspaceAffilie $espaceAffilie, Session $session, Generale $service, WSTransfert $transfert, WSMaritime $maritime)
    {
        $this->em = $em;
        $this->service = $service;
        $this->sejourHotel = $sejourHotel;
        $this->cms = $cms;
        $this->espaceAffilie = $espaceAffilie;
        $this->transfert = $transfert;
        $this->session = $session;
        $this->maritime = $maritime;

    }

    public function getFilters()
    {
        return [

            new TwigFilter('devise', $this->devise(...)),
            new TwigFilter('array_group_by', $this->array_group_by(...)),
            new TwigFilter('array_chunk', 'array_chunk'),
            new TwigFilter('json_decode', 'json_decode'),
            new TwigFilter('changeDeviseInString', $this->changeDeviseInString(...))
        ];
    }

    public function getFunctions()
    {
        return [
            new TwigFunction('listeAffilies', $this->listeAffilies(...)),
            new TwigFunction('referencementByRoute', $this->referencementByRoute(...)),
            new TwigFunction('rand_chaine', $this->genererChaineAleatoire(...)),
            new TwigFunction('getVillesHotels', $this->getVillesHotels(...)),
            new TwigFunction('getHotelsEquivalents', $this->getHotelsEquivalents(...)),
            new TwigFunction('getAllHotels', $this->getAllHotels(...)),
            new TwigFunction('getTopDestinations', $this->getTopDestinations(...)),
            new TwigFunction('getDestinations', $this->getDestinations(...)),
            new TwigFunction('getReferencement', $this->getReferencement(...)),
            new TwigFunction('roomsToArray', $this->roomsToArray(...)),
            new TwigFunction('file_exists', 'file_exists'),
            new TwigFunction('getAgence', $this->getAgence(...)),
            new TwigFunction('getPointVente', $this->getPointVente(...)),
            new TwigFunction('getPartenaire', $this->getPartenaire(...)),
            new TwigFunction('getlienUtils', $this->getlienUtils(...)),
            new TwigFunction('ArticlesElement', $this->ArticlesElement(...)),
            new TwigFunction('getReseauxSociaux', $this->getReseauxSociaux(...)),
            new TwigFunction('getDevise', $this->getDevise(...)),
            new TwigFunction('deviseSelected', $this->getDeviseSelected(...)),
            new TwigFunction('deviseAgence', $this->getDeviseAgence(...)),
            new TwigFunction('getCoursEchange', $this->getCoursEchange(...)),
            new TwigFunction('getConfigAffichage', $this->getConfigAffichage(...)),
            new TwigFunction('getLanguesTraduction', $this->getLanguesTraduction(...)),
            new TwigFunction('checkCustomTemplate', $this->checkCustomTemplate(...)),
            new TwigFunction('method_exists', $this->method_exists(...)),
            new TwigFunction('checkActionInIndexController', $this->checkActionInIndexController(...)),
            new TwigFunction('getVille', $this->getVille(...)),
            new TwigFunction('getAmicale', $this->getAmicale(...)),
            new TwigFunction('domaineBack', $this->domaineBack(...)),
            new TwigFunction('routeReservation', $this->routeReservation(...)),
            new TwigFunction('hasModule', $this->hasModule(...)),
            new TwigFunction('configAmicale', $this->configAmicale(...)),
            new TwigFunction('usortPrices', $this->usortPrices(...)),
            new TwigFunction('getPrix', $this->getPrix(...)),
            new TwigFunction('getRoute', $this->getRoute(...)),
            new TwigFunction('getPort', $this->getPort(...)),
            new TwigFunction('getPrixCabine', $this->getPrixCabine(...)),

        ];
    }

    public function method_exists($object, $method_name)
    {
        return method_exists($object, $method_name);
    }

    public function listeAffilies()
    {
        return $this->espaceAffilie->ListeAffilies();
    }

    public function configAmicale($amicale)
    {
        $configAmicale = [];
        if (file_exists('cache-webservices/configAmicale.php'))
            $configAmicale = include 'cache-webservices/configAmicale.php';

        return $configAmicale[$amicale] ?? [];
    }

    public function checkActionInIndexController($action)
    {
        return method_exists(IndexController::class, $action);
    }


    public function roomsToArray($rooms)
    {
        $occChambre = explode(';', $rooms);
        $rooms = [];
        foreach ($occChambre as $occChr) {
            $occPax = explode(',', $occChr);
            if ($occPax[0] == "")
                $occPax[0] = "0";
            $occPaxEnf = array_slice($occPax, 1);
            $rooms[] = [
                'Adult' => $occPax[0],
                'children' => count($occPaxEnf),
                'Child' => $occPaxEnf
            ];
        }
        return $rooms;
    }

    public function getReferencement()
    {
        return $this->cms->Referencement()['Referencement'];
    }

    public function getConfigAffichage()
    {
        if (!is_null($_configAffichage = $this->cms->ConfigFrontOffice()))
            return $_configAffichage['ConfigFrontOffice'];
    }

    public function getCoursEchange()
    {
        $default_devise = [
            "code" => "TND",
            "montant" => 1,
            "scale" => 3,
            "symbole" => "DT",
            "tndToDevise" => true,
            "periodes" => []
        ];
        $devises = array_column($this->cms->Devise()['Devises'], null, 'code');
        $devise = $this->session->get('devise', $default_devise);
        if (isset($devises[$devise['code']]))
            $devise = $devises[$devise['code']];

        $_devise = array_filter($devise['periodes'], function ($d) {
            $today = new \DateTime();
            return new \DateTime($d['dateDebut']) <= $today && new \DateTime($d['dateFin']) >= $today;
        });

        if (!empty($_devise)) {
            $devise['montant'] = current($_devise)['montant'];
            $devise['tndToDevise'] = current($_devise)['tndToDevise'];
        }

        return [
            'operation' => $devise['tndToDevise'] ? '*' : '/',
            'montant' => $devise['montant'] ?: 1,
            'symbole' => $devise['symbole'],
            'scale' => $devise['scale']
        ];
    }

    public function devise($montant, $showSymbole = false, $round = false)
    {
        if (!is_null($montant) && (is_float($montant) || is_numeric($montant))) {
            $devise = self::getCoursEchange();
            if ($round)
                $devise['scale'] = 0;

            $symbole = "";
            if ($showSymbole)
                $symbole = " {$devise['symbole']}";

            eval("\$montant = $montant{$devise['operation']}{$devise['montant']};");
            return number_format($montant, $devise['scale'], '.', '') . $symbole;
        } else
            return $montant;
    }

    function array_group_by($array, $key)
    {
        return $this->service->array_group_by($key, $array);
    }

    public function changeDeviseInString($str, $round = false)
    {

        $tabStr = explode(" ", (string) $str);
        $tabFinal = [];

        foreach ($tabStr as $value) {
            if (strtoupper($value) !== "DT" && strtoupper($value) !== "TND") {

                if (filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION)) {

                    array_push($tabFinal, $this->devise(filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION), true, $round));
                } else {
                    array_push($tabFinal, $value);
                }

            }

        }

        $res = implode(" ", $tabFinal);

        return $res;
    }


    public function hasModule($module)
    {
        return $this->service->hasModule($module);
    }

    public function getDestinations()
    {
        return $this->transfert->Destination()['Destinations'];
    }

    public function getHotelsEquivalents()
    {
        return $this->cms->HotelsEquivalent()['HotelsEquivalent'];
    }

    public function getAllHotels()
    {
        return $this->cms->Hotel()['Hotels'];
    }

    public function getTopDestinations()
    {
        return $this->cms->TopDestinations()['TopDestinations'];
    }

    public function getVillesHotels($produit = 'SHT', $onlySearchCity = false, $destination = '', $format = 'typeahead')
    {
        $villes_hotels = [];
        if ($produit == 'SHT') {
            $villes_hotels = $this->cms->Ville()['Villes'];
            if (!$onlySearchCity)
                $villes_hotels = array_merge($villes_hotels, $this->cms->Hotel()['Hotels']);
        }


        $_destination = explode('-', (string) $destination);
        $array_filter = [];
        if (count($_destination) == 2) {
            $type = $_destination[0];
            $id = $_destination[1];

            if ($produit == 'SHE')
                $villes_hotels = $this->sejourHotel->ListCityHotel([
                    'Keywords' => $id,
                    'onlySearchCity' => $onlySearchCity
                ])['ListCityHotel'];

            $array_filter = array_filter($villes_hotels, fn($item) => $item['type'] == $type and $item['id'] == $id);
        }

        if (!empty($array_filter))
            $selected_destination = current($array_filter);
        else {
            $search_recommended = explode('###', (string) $this->cms->ConfigFrontOffice()['ConfigFrontOffice']['HOTEL']['SEARCH_RECOMMENDED']);
            if (count($search_recommended) > 1 && $destination == "all")
                $search_recommended = $search_recommended[1];
            else
                $search_recommended = $search_recommended[0];
            $key = array_search($search_recommended, array_column($villes_hotels, 'name'));
            $selected_destination = $key !== false ? $villes_hotels[$key] : null;
        }

        if ($format == 'jsuites') {
            $villes_hotels = array_merge(
                array_map(self::format_jsuites(...), $this->cms->GroupeVillesHotels()['GroupeVillesHotels']),
                array_map(self::format_jsuites(...), $villes_hotels)
            );
        }

        return [
            'destinations' => $villes_hotels,
            'selected_destination' => $selected_destination
        ];
    }

    function format_jsuites($item)
    {
        $_item = [
            'pays' => $item['pays'],
            'ville' => $item['ville'],
            'group' => $item['group'] ?? ['v' => 'Ville', 'h' => 'Hôtel'][$item['type']],
            'value' => "{$item['type']}-{$item['id']}",
            'text' => "{$item['name']}, {$item['destination']}",
            'image' => ['v' => "/assets-commun/images/icons-jsuites/map.svg", 'h' => "/assets-commun/images/icons-jsuites/chambre.svg"][$item['type']],
        ];

        if (isset($item['hotel']))
            $_item['hotel'] = $item['hotel'];

        return $_item;
    }

    public function checkCustomTemplate($template)
    {
        return $this->service->checkCustomTemplate($template);
    }

    public function getAgence()
    {
        return $this->cms->Agence()['Agence'];
    }

    public function getAmicale()
    {
        return $this->cms->Amicale();
    }

    public function domaineBack($domaine_back = null)
    {
        return $this->service->domaineBack($domaine_back);
    }

    public function getPointVente($franchise = true)
    {
        $pointvente = $this->cms->PointVente(['franchis' => $franchise])['PointsVente'];
        return $pointvente;
    }

    public function getPartenaire()
    {
        $partenaire = $this->cms->Partenaire()['Partenaires'];
        return $partenaire;
    }

    public function getlienUtils()

    {
        $lienutils = $this->cms->LienElement()['LiensElement'];
        return $lienutils;
    }

    public
    function referencementByRoute($route, $path, $balise)
    {
        $referencements = $this->cms->ReferencementRoute();
        if (!isset($referencements['ReferencementRoute']))
            return "";

        $referencements = array_filter($referencements['ReferencementRoute'], fn($referencement) => is_null($referencement['path']) or
            ($referencement['avecParams'] and str_starts_with((string) $path, $referencement['path'])) or
            (!$referencement['avecParams'] and $referencement['route'] == $route));
        $injection = "";
        foreach ($referencements as $referencement)
            if ($_injection = $referencement["injection"][$balise])
                if ($referencement["injection"]["mode_$balise"] == "css")
                    $injection .= "<style>$_injection</style>";
                elseif ($referencement["injection"]["mode_$balise"] == "javascript")
                    $injection .= "<script>$_injection</script>";
                else
                    $injection .= $_injection;

        return $injection;
    }

    public function ArticlesElement($domaine_back = null)
    {
        $article = $this->cms->ArticlesElement($domaine_back)['ArticlesElement'];
        return $article;
    }

    public function getReseauxSociaux()
    {
        $reseauxsociaux = $this->cms->ReseauxSociaux()['ReseauxSociaux'];
        return $reseauxsociaux;
    }

    public function getDevise()
    {
        $devise = $this->cms->Devise()['Devises'];
        return $devise;
    }

    public function getVille()
    {
        return $this->cms->Ville()['Villes'];
    }

    public function getDeviseSelected()
    {
        return $this->session->get('devise');
    }

    public function getDeviseAgence()
    {
        return $this->session->get('devise-agence');
    }

    public function getLanguesTraduction()
    {
        $langues = [
            'af' =>
                [
                    'flag' => 'af',
                    'libelle' => 'Afrikanns',
                ],
            'sq' =>
                [
                    'flag' => 'sq',
                    'libelle' => 'Albanais',
                ],
            'ar' =>
                [
                    'flag' => 'tn',
                    'libelle' => 'Arabe',
                ],
            'hy' =>
                [
                    'flag' => 'hy',
                    'libelle' => 'Arménien',
                ],
            'eu' =>
                [
                    'flag' => 'eu',
                    'libelle' => 'Basque',
                ],
            'bn' =>
                [
                    'flag' => 'bn',
                    'libelle' => 'Bengali',
                ],
            'bg' =>
                [
                    'flag' => 'bg',
                    'libelle' => 'Bulgare',
                ],
            'ca' =>
                [
                    'flag' => 'ca',
                    'libelle' => 'Catalan',
                ],
            'km' =>
                [
                    'flag' => 'km',
                    'libelle' => 'Cambodgien',
                ],
            'zh' =>
                [
                    'flag' => 'zh',
                    'libelle' => 'Mandarin Chinois)',
                ],
            'hr' =>
                [
                    'flag' => 'hr',
                    'libelle' => 'Croation',
                ],
            'cs' =>
                [
                    'flag' => 'cs',
                    'libelle' => 'Tchèque',
                ],
            'da' =>
                [
                    'flag' => 'da',
                    'libelle' => 'Danois',
                ],
            'nl' =>
                [
                    'flag' => 'nl',
                    'libelle' => 'Néerlandais',
                ],
            'en' =>
                [
                    'flag' => 'us',
                    'libelle' => 'Anglais',
                ],
            'et' =>
                [
                    'flag' => 'et',
                    'libelle' => 'Estonien',
                ],
            'fj' =>
                [
                    'flag' => 'fj',
                    'libelle' => 'Fidji',
                ],
            'fi' =>
                [
                    'flag' => 'fi',
                    'libelle' => 'Finlandais',
                ],
            'fr' =>
                [
                    'flag' => 'fr',
                    'libelle' => 'Français',
                ],
            'ka' =>
                [
                    'flag' => 'ka',
                    'libelle' => 'Géorgien',
                ],
            'de' =>
                [
                    'flag' => 'de',
                    'libelle' => 'Allemand',
                ],
            'el' =>
                [
                    'flag' => 'el',
                    'libelle' => 'Grec',
                ],
            'gu' =>
                [
                    'flag' => 'gu',
                    'libelle' => 'Gujarati',
                ],
            'he' =>
                [
                    'flag' => 'he',
                    'libelle' => 'Hébreu',
                ],
            'hi' =>
                [
                    'flag' => 'hi',
                    'libelle' => 'Hindi',
                ],
            'hu' =>
                [
                    'flag' => 'hu',
                    'libelle' => 'Hongrois',
                ],
            'is' =>
                [
                    'flag' => 'is',
                    'libelle' => 'Islandais',
                ],
            'id' =>
                [
                    'flag' => 'id',
                    'libelle' => 'Indonésien',
                ],
            'ga' =>
                [
                    'flag' => 'ga',
                    'libelle' => 'Irlandais',
                ],
            'it' =>
                [
                    'flag' => 'it',
                    'libelle' => 'Italien',
                ],
            'ja' =>
                [
                    'flag' => 'ja',
                    'libelle' => 'Japonais',
                ],
            'jw' =>
                [
                    'flag' => 'jw',
                    'libelle' => 'Javanais',
                ],
            'ko' =>
                [
                    'flag' => 'ko',
                    'libelle' => 'Coréen',
                ],
            'la' =>
                [
                    'flag' => 'la',
                    'libelle' => 'Latin',
                ],
            'lv' =>
                [
                    'flag' => 'lv',
                    'libelle' => 'Letton',
                ],
            'lt' =>
                [
                    'flag' => 'lt',
                    'libelle' => 'Lituanien',
                ],
            'mk' =>
                [
                    'flag' => 'mk',
                    'libelle' => 'Macédonien',
                ],
            'ms' =>
                [
                    'flag' => 'ms',
                    'libelle' => 'Malais',
                ],
            'ml' =>
                [
                    'flag' => 'ml',
                    'libelle' => 'Malayalam',
                ],
            'mt' =>
                [
                    'flag' => 'mt',
                    'libelle' => 'Maltais',
                ],
            'mi' =>
                [
                    'flag' => 'mi',
                    'libelle' => 'Maori',
                ],
            'mr' =>
                [
                    'flag' => 'mr',
                    'libelle' => 'Marathi',
                ],
            'mn' =>
                [
                    'flag' => 'mn',
                    'libelle' => 'Mongol',
                ],
            'ne' =>
                [
                    'flag' => 'ne',
                    'libelle' => 'Népalais',
                ],
            'no' =>
                [
                    'flag' => 'no',
                    'libelle' => 'Norvégien',
                ],
            'fa' =>
                [
                    'flag' => 'fa',
                    'libelle' => 'Persan',
                ],
            'pl' =>
                [
                    'flag' => 'pl',
                    'libelle' => 'Polonais',
                ],
            'pt' =>
                [
                    'flag' => 'pt',
                    'libelle' => 'Portugais',
                ],
            'pa' =>
                [
                    'flag' => 'pa',
                    'libelle' => 'Punjabi',
                ],
            'qu' =>
                [
                    'flag' => 'qu',
                    'libelle' => 'Quechua',
                ],
            'ro' =>
                [
                    'flag' => 'ro',
                    'libelle' => 'Roumain',
                ],
            'ru' =>
                [
                    'flag' => 'ru',
                    'libelle' => 'Russe',
                ],
            'sm' =>
                [
                    'flag' => 'sm',
                    'libelle' => 'Samoan',
                ],
            'sr' =>
                [
                    'flag' => 'sr',
                    'libelle' => 'Serbe',
                ],
            'sk' =>
                [
                    'flag' => 'sk',
                    'libelle' => 'Slovaque',
                ],
            'sl' =>
                [
                    'flag' => 'sl',
                    'libelle' => 'Slovène',
                ],
            'es' =>
                [
                    'flag' => 'es',
                    'libelle' => 'Espanol',
                ],
            'sw' =>
                [
                    'flag' => 'sw',
                    'libelle' => 'Swahili',
                ],
            'sv' =>
                [
                    'flag' => 'sv',
                    'libelle' => 'Suédois',
                ],
            'ta' =>
                [
                    'flag' => 'ta',
                    'libelle' => 'Tamil',
                ],
            'tt' =>
                [
                    'flag' => 'tt',
                    'libelle' => 'Tatar',
                ],
            'te' =>
                [
                    'flag' => 'te',
                    'libelle' => 'Telugu',
                ],
            'th' =>
                [
                    'flag' => 'th',
                    'libelle' => 'Thaïlandais',
                ],
            'bo' =>
                [
                    'flag' => 'bo',
                    'libelle' => 'Tibétain',
                ],
            'to' =>
                [
                    'flag' => 'to',
                    'libelle' => 'Tonga',
                ],
            'tr' =>
                [
                    'flag' => 'tr',
                    'libelle' => 'Turc',
                ],
            'uk' =>
                [
                    'flag' => 'uk',
                    'libelle' => 'Ukrainien',
                ],
            'ur' =>
                [
                    'flag' => 'ur',
                    'libelle' => 'Ourdou',
                ],
            'uz' =>
                [
                    'flag' => 'uz',
                    'libelle' => 'Ouzbek',
                ],
            'vi' =>
                [
                    'flag' => 'vi',
                    'libelle' => 'Vietnamien',
                ],
            'cy' =>
                [
                    'flag' => 'cy',
                    'libelle' => 'Gallois',
                ],
            'xh' =>
                [
                    'flag' => 'xh',
                    'libelle' => 'Xhosa',
                ]
        ];
        if (file_exists("langues-traduction.php"))
            $langues = include "langues-traduction.php";

        return $langues;
    }

    function genererChaineAleatoire($longueur = 10)
    {
        $caracteres = 'abcdefghijklmnopqrstuvwxyz';
        $chaineAleatoire = '';
        for ($i = 0; $i < $longueur; $i++)
            $chaineAleatoire .= $caracteres[random_int(0, strlen($caracteres) - 1)];

        return $chaineAleatoire;
    }

    public function routeReservation()
    {
        $routes = [];
        if ($this->hasModule('sejour'))
            $routes[] = [
                'libelle' => 'Séjour',
                'route_liste' => 'espace_affilie_reservations',
                'route_details' => 'espace_affilie_reservation_detail'
            ];
        if ($this->hasModule('voyages-organise')) {
            $routes[] = [
                'libelle' => 'Voyages',
                'route_liste' => 'espace_affilie_reservations_voyageorganise',
                'route_details' => 'espace_affilie_reservation_detail_voyageorganise'
            ];
            $routes[] = [
                'libelle' => 'Omra',
                'route_liste' => 'espace_affilie_reservations_omraorganise',
                'route_details' => 'espace_affilie_reservation_detail_omraorganise'
            ];
            $routes[] = [
                'libelle' => 'Circuits',
                'route_liste' => 'espace_affilie_reservations_circuitorganise',
                'route_details' => 'espace_affilie_reservation_detail_circuitorganise'
            ];
            $routes[] = [
                'libelle' => 'Croisières',
                'route_liste' => 'espace_affilie_reservations_croisieres',
                'route_details' => 'espace_affilie_reservation_detail_croisieres'
            ];
            $routes[] = [
                'libelle' => 'Transfert',
                'route_liste' => 'espace_affilie_reservations_transfert',
                'route_details' => 'espace_affilie_detail_reservation_transfert'
            ];
            $routes[] = [
                'libelle' => 'Liste',
                'route_liste' => 'espace_affilie_reservations_liste',
            ];
        }
        if ($this->hasModule('voyages-package'))
            $routes[] = [
                'libelle' => 'Package',
                'route_liste' => 'espace_affilie_reservations_package',
                'route_details' => 'espace_affilie_reservation_detail_package'
            ];

        return $routes;
    }

    public function usortPrices($sailings)
    {
        $sort_prices = $sailings['prices'];
        usort($sort_prices, fn($a, $b) => $a['TicketTotal'] > $b['TicketTotal']);
        return $sort_prices;
    }

    public function getPrix($sailings, $type = 'TicketTotal')
    {
        $prix = 0;
        $array = [];
        $sort_array = [];

        foreach ($sailings as $k => $sailing) {
            foreach ($sailing["prices"] as $price) {
                $array[$k][$price["Index"]]['TicketTotal'] = $price["TicketTotal"];
                $array[$k][$price["Index"]]['GrossTotal'] = $price["GrossTotal"];
            }
        }

        foreach ($array as $value) {
            usort($value, fn($a, $b) => $a['TicketTotal'] > $b['TicketTotal']);
            $sort_array[] = $value;
        }

        foreach ($sort_array as $value) {
            $prix += $value[0][$type];
        }

        return $prix;
    }

    public function getRoute($code, $provider = null)
    {
        $param = [
            'code' => $code,
            'provider' => $provider
        ];
        $route = $this->maritime->getRoute($param);
        return $route['Route'];
    }

    public function getPort($code, $provider = null)
    {
        $param = [
            'code' => $code,
            'provider' => $provider
        ];
        $port = $this->maritime->getPort($param);
        return $port['Port'];
    }

    public function getPrixCabine($sailings, $cabines)
    {
        $prix = 0;
        $currency = null;
        $array = [];
        $arrayCabine = explode(',', $cabines);
        foreach ($sailings as $k => $sailing) {
            $prix += $sailing["prices"][$arrayCabine[$k]]["TicketTotal"];
        }
        foreach ($array as $value) {
            $prix += min($value);
        }

        return $prix;
    }
}