<?php

namespace App\Controller\Package;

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
        2 => 'Voyages à la carte',
        3 => 'Circuits en tunisie organisés',
        4 => 'Circuits en tunisie  à la carte',
        5 => 'Croisières',
        6 => 'Omra',
        7 => 'Omra À La Carte',
    );

    private $routesPackageByType = array(
        1 => [
            'liste' => 'front_package_liste',
            'details' => 'front_package_details'
        ],
        2 => [
            'liste' => 'front_voyagecarte_liste',
            'details' => 'front_voyagecarte_details'
        ],
        3 => [
            'liste' => 'front_circuitorganise_liste',
            'details' => 'front_circuitorganise_details'
        ],
        4 => [
            'liste' => '',
            'details' => 'front_circuitcarte_details'
        ],
        5 => [
            'liste' => 'front_croisieres_liste',
            'details' => 'front_croisieres_details'
        ],
        6 => [
            'liste' => 'front_omraorganise_liste',
            'details' => 'front_omraorganise_details'
        ],
        7 => [
            'liste' => 'front_omracarte_liste',
            'details' => 'front_omracarte_details'
        ]
    );

    /**
     * @Route("/voyages-organises/list/{debut}/{fin}/{occupations}/{type}/{themes}/{destinations}/{pays}", options={"expose"=true}, name="front_package_liste", defaults={"type":1,"themes":"all","destinations":"all","pays":"all","occupations":"2","debut":"now","fin":null})
     */
    public function listPackages($debut, $fin, $occupations, $type, $themes, $destinations, $pays): Response
    {
        if ($debut == "now")
            $debut = date('Y-m-d');
        if (!$fin)
            $fin = (new \DateTime("+3 month"))->format('Y-m-d');

        return $this->render($this->service->checkCustomTemplate('Package/listvoyages.html.twig'), [
            'title' => $this->typeVoyages[$type],
            'debut' => $debut,
            'fin' => $fin,
            'occupations' => $occupations,
            'themes' => $themes,
            'destinations' => $destinations,
            'pays' => $pays,
            'type' => $type,
        ]);

    }

    /**
     * @Route("/json-packages/{type}", options={"expose"=true}, name="front_json_packages_liste")
     */
    public function jsonPackage($type, WSVoyagesOrganise $voyagesOrganise)
    {
        $listeVoyages = $voyagesOrganise->ListePackage($_GET);
        $voyages = array();
        foreach ($listeVoyages['Resultat'] as $voyage) {
            $_voyages = $voyage;
            $_voyages['route'] = $this->get('router')->generate($this->routesPackageByType[$voyage['type']]['details'], array('slug' => $voyage['slug'], 'occupations' => $_GET['occupations']));
            $voyages['Voyage'][] = $_voyages;
        }
        $voyages['filtre'] = $listeVoyages['filtre'];
        $voyages['referentielle'] = $listeVoyages['referentielle'];
        return new JsonResponse($voyages);
    }

    /**
     * @Route("/package/{slug}/{occupations}", options={"expose"=true}, name="front_package_details", defaults={"occupations":"2"})
     */
    public function detailsPackage($slug, $occupations, WSVoyagesOrganise $voyagesOrganise, WSCMS $WSCMS, Trail $trail, Session $session): Response
    {
        $detailsVoyages = $voyagesOrganise->DetailsPackage(['slug' => $slug, 'occupations' => $occupations]);

        $type = $detailsVoyages['Resultat'] ['type'];

        $trail->add($this->typeVoyages[$type], $this->routesPackageByType[$type]['liste']);

        $configAffichage = array();
        if (!is_null($WSCMS->ConfigFrontOffice()))
            $configAffichage = $WSCMS->ConfigFrontOffice()['ConfigFrontOffice'];
        $facebook = $WSCMS->ReseauxSociaux()['ReseauxSociaux']['facebook'];

        if (isset($detailsVoyages['Resultat'])) {
            $detailsVoyages = $detailsVoyages['Resultat'];
            //dd($detailsVoyages);
            return $this->render($this->service->checkCustomTemplate('Package/details/details.html.twig'),
                [
                    'details' => $detailsVoyages,
                    'configAffichage' => $configAffichage,
                    'facebook' => $facebook
                ]);
        } else {
            return $this->render('bundles/TwigBundle/Exception/error500.html.twig');
        }
    }

    /**
     * @Route("/reservation-package/{slug}",  name="front_package_reservation", defaults={"slug":null})
     */
    public function reservationVoyages($slug,WSCMS $WSCMS, WSVoyagesOrganise $voyagesOrganise, Request $request): Response
    {
        $post = $_POST;
        if ($request->isMethod('POST') && isset($_POST['data_query'])) {
            $reservationPackage = $voyagesOrganise->saveReservationPackage($post);
            dd($reservationPackage);

            $post = $post['data_query'];
        }

        $preReservationPackage = $voyagesOrganise->saveReservationPackage(['data_query' => $post, 'preReservation' => true]);

        if (isset($preReservationPackage['Error'])) {
            $this->addFlash('danger', $preReservationPackage['Error']);
            return $this->redirect($_SERVER['HTTP_REFERER']);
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
            'montant' => $preReservationPackage['total']['vente']
        ]);

        return $this->render($this->service->checkCustomTemplate('Package/reservation.html.twig'), [
            'package' => $preReservationPackage,
            'rib' => $ModePayement['ModePayement']['CoordonnnesBancarie'],
            'rip' => $ModePayement['ModePayement']['CoordonnnesPostales'],
            'methodPayment' => $ModePayement['ModePayement']['MethodPayment'],
            'typePayment' => $ModePayement['ModePayement']['TypePayment'],
            'pointsventes' => $pointsventes,
            'data_query' => $post
        ]);
    }

    /**
     * @Route("/confirmation-package/{slug}",  name="confirmation_package")
     */
    public function confirmation($slug, WSVoyagesOrganise $voyagesOrganise, Request $request, Trail $trail): Response
    {

        return $this->render($this->service->checkCustomTemplate('Package/succes.html.twig'),
            [
                'succes' => "",
                'detailreservation' => $_POST,
            ]
        );

    }
}
