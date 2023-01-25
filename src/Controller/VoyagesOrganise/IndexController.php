<?php

namespace App\Controller\VoyagesOrganise;

use App\Service\Generale;
use App\Service\WSCMS;
use App\Service\WSVoyagesOrganise;
use APY\BreadcrumbTrailBundle\BreadcrumbTrail\Trail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface as Session;
use Symfony\Component\Routing\Annotation\Route;


class IndexController extends AbstractController
{
    public function __construct(Generale $service)
    {
        $this->service = $service;
    }

    private $typeVoyages = array(
        1 => 'Voyages Organisés',
        2 => 'voyages à la carte',
        3 => 'circuits en tunisie organisés',
        4 => 'circuits en tunisie  à la carte',
        5 => 'croisières',
        6 => 'Omra',
        7 => 'Omra À La Carte',
        8 => 'Événements',
    );

    private $routeListeVoyageByType = array(
        1 => [
            'libelle' => 'Voyages Organisés',
            'route' => 'front_voyagecarte_liste',
            'route_details'=>'front_voyageorganise_details'
        ],
        2 => [
            'libelle' => 'Voyages à la carte',
            'route' => 'front_voyagecarte_liste',
            'route_details'=>'front_voyagecarte_details'
        ],
        3 => [
            'libelle' => 'Circuits en tunisie organisés',
            'route' => 'front_circuitorganise_liste',
            'route_details'=>'front_circuitorganise_details'
        ],
        4 => [
            'libelle' => 'Circuits en tunisie  à la carte',
            'route' => 'front_circuitcarte_liste',
            'route_details'=>'front_circuitcarte_details'
        ],
        5 => [
            'libelle' => 'Croisières',
            'route' => 'front_croisieres_liste',
            'route_details'=>'front_croisieres_details'
        ],
        6 => [
            'libelle' => 'Omra',
            'route' => 'front_omraorganise_liste',
            'route_details'=>'front_omraorganise_details'
        ],
        7 => [
            'libelle' => 'Omra À La Carte',
            'route' => 'front_omracarte_liste',
            'route_details'=>'front_omracarte_details'
        ],
        8 => [
            'libelle' => 'Evenement',
            'route' => 'front_evenement_liste',
            'route_details'=>'front_evenement_details'
        ]
    );

    /**
     * @Route("/circuits-en-tunisie-organise/liste/{type}/{themes}/{destinations}/{pays}", options={"expose"=true}, name="front_circuitorganise_liste", defaults={"type":3,"themes":"all","destinations":"all","pays":"all"})
     * @Route("/croisieres/liste/{type}/{themes}/{destinations}/{pays}", options={"expose"=true}, name="front_croisieres_liste", defaults={"type":5,"themes":"all","destinations":"all","pays":"all"})
     * @Route("/voyages-a-la-carte/liste/{type}/{themes}/{destinations}/{pays}", options={"expose"=true}, name="front_voyagecarte_liste", defaults={"type":2,"themes":"all","destinations":"all","pays":"all"})
     * @Route("/circuits-en-tunisie-a-la-carte/liste/{type}/{themes}/{destinations}/{pays}", options={"expose"=true}, name="front_circuitcarte_liste", defaults={"type":4,"themes":"all","destinations":"all","pays":"all"})
     * @Route("/voyages-organises/liste/{type}/{themes}/{destinations}/{pays}", options={"expose"=true}, name="front_voyageorganise_liste", defaults={"type":1,"themes":"all","destinations":"all","pays":"all"})
     * @Route("/omra-organisee/liste/{type}/{themes}/{destinations}/{pays}", options={"expose"=true}, name="front_omraorganise_liste", defaults={"type":6,"themes":"all","destinations":"all","pays":"all"})
     * @Route("/omra-a-la-carte/liste/{type}/{themes}/{destinations}/{pays}", options={"expose"=true}, name="front_omracarte_liste", defaults={"type":7,"themes":"all","destinations":"all","pays":"all"})
     * @Route("/evenement/liste/{type}/{themes}/{destinations}/{pays}", options={"expose"=true}, name="front_evenement_liste", defaults={"type":8,"themes":"all","destinations":"all","pays":"all"})
     */
    public function listvoyages($type, $themes, $destinations, $pays, Session $session, Request $request): Response
    {
        if (!$this->service->hasModule('voyages-organise'))
        {
            $this->addFlash('danger','Produit sans licence');
            return $this->render('bundles/TwigBundle/Exception/error404.html.twig');
        }

        $key = "title_{$request->get('_route')}_" . implode('-', $request->get('_route_params'));
        if (isset($_GET['title'])) {
            $session->set($key, $_GET['title']);
            return $this->redirectToRoute($request->get('_route'), $request->get('_route_params'));
        }


        return $this->render($this->service->checkCustomTemplate('VoyagesOrganise/listvoyages.html.twig'), [
            'title' => $session->get($key, $this->typeVoyages[$type]),
            'themes' => $themes,
            'destinations' => $destinations,
            'pays' => $pays,
            'type' => $type,
        ]);

    }

    public function jsonVoyages($type, WSVoyagesOrganise $voyagesOrganise)
    {

        $listeVoyages = $voyagesOrganise->getListe($_GET);
        $voyages = array();
        foreach ($listeVoyages['Resultat'] as $voyage) {
            $_voyages = $voyage;
            $_voyages['route'] = $this->get('router')->generate($this->routeListeVoyageByType[$voyage['type']]['route_details'], array('slug' => $voyage['slug']));
            $voyages['Voyage'][] = $_voyages;


//            if ($voyage['type'] == 1) {
//                $_voyages = $voyage;
//                $_voyages['route'] = $this->get('router')->generate('front_voyageorganise_details', array('slug' => $voyage['slug']));
//                $voyages['Voyage'][] = $_voyages;
//            }
//            if ($voyage['type'] == 2) {
//                $_voyages = $voyage;
//                $_voyages['route'] = $this->get('router')->generate('front_voyagecarte_details', array('slug' => $voyage['slug']));
//                $voyages['Voyage'][] = $_voyages;
//            }
//            if ($voyage['type'] == 3) {
//                $_voyages = $voyage;
//                $_voyages['route'] = $this->get('router')->generate('front_circuitorganise_details', array('slug' => $voyage['slug']));
//                $voyages['Voyage'][] = $_voyages;
//            }
//            if ($voyage['type'] == 4) {
//                $_voyages = $voyage;
//                $_voyages['route'] = $this->get('router')->generate('front_circuitcarte_details', array('slug' => $voyage['slug']));
//                $voyages['Voyage'][] = $_voyages;
//            }
//            if ($voyage['type'] == 5) {
//                $_voyages = $voyage;
//                $_voyages['route'] = $this->get('router')->generate('front_croisieres_details', array('slug' => $voyage['slug']));
//                $voyages['Voyage'][] = $_voyages;
//            }
//            if ($voyage['type'] == 6) {
//                $_voyages = $voyage;
//                $_voyages['route'] = $this->get('router')->generate('front_omraorganise_details', array('slug' => $voyage['slug']));
//                $voyages['Voyage'][] = $_voyages;
//            }
//            if ($voyage['type'] == 7) {
//                $_voyages = $voyage;
//                $_voyages['route'] = $this->get('router')->generate('front_omracarte_details', array('slug' => $voyage['slug']));
//                $voyages['Voyage'][] = $_voyages;
//            }
//            if ($voyage['type'] == 8) {
//                $_voyages = $voyage;
//                $_voyages['route'] = $this->get('router')->generate('front_evenement_liste', array('slug' => $voyage['slug']));
//                $voyages['Voyage'][] = $_voyages;
//            }

        }
        $voyages['filtre'] = $listeVoyages['filtre'];
        $voyages['referentielle'] = $listeVoyages['referentielle'];
        return new JsonResponse($voyages);
    }

    public function detailsVoyages($slug, WSVoyagesOrganise $voyagesOrganise, WSCMS $WSCMS, Trail $trail, Session $session): Response
    {

        $detailsVoyages = $voyagesOrganise->getDetails(['slug' => $slug]);
        $type = $detailsVoyages['Resultat'] ['type'];

        $trail->add($this->routeListeVoyageByType[$type]['libelle'], $this->routeListeVoyageByType[$type]['route']);

        $configAffichage = array();
        if (!is_null($WSCMS->ConfigFrontOffice()))
            $configAffichage = $WSCMS->ConfigFrontOffice()['ConfigFrontOffice'];
        $facebook = $WSCMS->ReseauxSociaux()['ReseauxSociaux']['facebook'];

        if (isset($detailsVoyages['Resultat'])) {
            $detailsVoyages = $detailsVoyages['Resultat'];
            return $this->render($this->service->checkCustomTemplate('VoyagesOrganise/details/details.html.twig'),
                [
                    'details' => $detailsVoyages,
                    'configAffichage' => $configAffichage,
                    'facebook' => $facebook,
                    'type' => $type
                ]);
        } else {
            return $this->render('bundles/TwigBundle/Exception/error500.html.twig');
        }
    }

    /**
     * @Route("/reservation/{slug}/{pack}/{periode}",  name="reservation")
     */
    public function reservationVoyages($slug, $pack, $periode, WSVoyagesOrganise $voyagesOrganise, WSCMS $WSCMS, Trail $trail, Session $session): Response
    {
        $detailsVoyages=$voyagesOrganise->getDetails(['slug' => $slug])['Resultat'];
        $type =  $detailsVoyages['type'];
        $libelle = $detailsVoyages['libelle'];

        $trail->add($this->routeListeVoyageByType[$type]['libelle'], $this->routeListeVoyageByType[$type]['route']);
        $trail->add($libelle, "front_voyagecarte_details", ['slug' => $slug]);

        $_pack = array();
        $_periode = array();
        $periodes = $detailsVoyages['PERIODES'];

        foreach ($periodes as $periode) {
            foreach ($periode['PACKS'] as $pck) {

                if ($pck['id'] == $pack) {
                    $_pack = $pck;
                    $_periode = $periode;
                }
            }
        }

        $pointsventes = array_map(function ($item) {
            $tel = [];
            if ($item['tel1'])
                $tel[] = $item['tel1'];
            if ($item['tel2'])
                $tel[] = $item['tel2'];
            if ($item['fax'])
                $tel[] = $item['fax'];
            return [
                'id' => $item['id'],
                'libelle' => $item['libelle'],
                'tel' => implode(' / ', $tel),
                'adresse' => $item['adresse'],
            ];
        }, $WSCMS->PointVente()['PointsVente']);
        $ModePayement = $WSCMS->ModePayement([
            'produit' => 'VO',
            'montant' => $detailsVoyages['prix']
        ]);
        $configAffichage = array();
        if (!is_null($WSCMS->ConfigFrontOffice()))
            $configAffichage = $WSCMS->ConfigFrontOffice()['ConfigFrontOffice'];
        $facebook = $WSCMS->ReseauxSociaux()['ReseauxSociaux']['facebook'];
        return $this->render($this->service->checkCustomTemplate('VoyagesOrganise/reservation.html.twig'),
            [
                'details' => $detailsVoyages,
                'packs' => $_pack,
                'periode' => $_periode,
                'rib' => $ModePayement['ModePayement']['CoordonnnesBancarie'],
                'rip' => $ModePayement['ModePayement']['CoordonnnesPostales'],
                'methodPayment' => $ModePayement['ModePayement']['MethodPayment'],
                'typePayment' => $ModePayement['ModePayement']['TypePayment'],
                'pointsventes' => $pointsventes,
                'configAffichage' => $configAffichage,
                'facebook' => $facebook,
                'type' => $type
            ]);
    }

    /**
     * @Route("/confirmation/{slug}",  name="confirmation")
     */
    public function saveReservation($slug, WSVoyagesOrganise $voyagesOrganise, Request $request, Trail $trail): Response
    {
        $detailsVoyages = $voyagesOrganise->getDetails(['slug' => $slug])['Resultat'];
        $type = $detailsVoyages['type'];
        $libelle = $detailsVoyages['libelle'];

        $trail->add($this->routeListeVoyageByType[$type]['libelle'], $this->routeListeVoyageByType[$type]['route']);
        $trail->add($libelle, "front_voyagecarte_details", ['slug' => $slug]);

        $uniqid = sha1(uniqid(mt_rand(), TRUE));
        if ($request->files->get('fichier') != null) {
            foreach ($request->files->get('fichier') as $i => $file)
                $_POST['data']['file-passeport'][] = [
                    'nom' => "$i-$uniqid.{$file->guessExtension()}",
                    'ordre' => 0,
                    'nomOrigine' => $file->getClientOriginalName(),
                    'taille' => '',
                    'width' => getimagesize($file)[0],
                    'height' => getimagesize($file)[1]
                ];

        }


        foreach ($_POST['data'] as $key => &$value)
            if (strpos($key, '_nom_') !== false && $value == "")
                $value = "*";


        $res = $voyagesOrganise->saveReservation($_POST);

        if ($request->isXmlHttpRequest())
            return new JsonResponse($res);

        if (isset($res['Resultat']['id']))
            if ($request->files->get('fichier') != null)
                foreach ($request->files->get('fichier') as $i => $file)
                    $file->move($res['uploadRootDir'], "$i-$uniqid.{$file->guessExtension()}");

        return $this->render($this->service->checkCustomTemplate('VoyagesOrganise/succes.html.twig'),
            [
                'succes' => $res,
                'detailreservation' => $_POST,
                'type' => $type
            ]
        );

    }

    /**
     * @Route("/gettotal/{slug}",  name="gettotal")
     */
    public function getTotal($slug, WSVoyagesOrganise $voyagesOrganise, Request $request): Response
    {
        $uniqid = sha1(uniqid(mt_rand(), TRUE));
        if ($request->files->get('fichier') != null) {
            foreach ($request->files->get('fichier') as $i => $file)
                $_POST['data']['file-passeport'][] = [
                    'nom' => "$i-$uniqid.{$file->guessExtension()}",
                    'ordre' => 0,
                    'nomOrigine' => $file->getClientOriginalName(),
                    'taille' => '',
                    'width' => getimagesize($file)[0],
                    'height' => getimagesize($file)[1]
                ];

        }

        $res = $voyagesOrganise->saveReservation($_POST);


        if (isset($res['Resultat']['id']))
            if ($request->files->get('fichier') != null)
                foreach ($request->files->get('fichier') as $i => $file)
                    $file->move($res['uploadRootDir'], "$i-$uniqid.{$file->guessExtension()}");

        return $this->render($this->service->checkCustomTemplate('VoyagesOrganise/reservation-content.html.twig'),
            [
                'recap' => $res,
                'detailreservation' => $_POST,
            ]
        );

    }
}
