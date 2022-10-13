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
use Symfony\Component\HttpFoundation\Session\SessionInterface As Session;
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
     * @Route("/reservation/{slug}/{pack}/{periode}",  name="reservation")
     */
    public function reservationVoyages($slug, $pack, $periode, WSVoyagesOrganise $voyagesOrganise, WSCMS $WSCMS, Trail $trail, Session $session): Response
    {
        $type = $voyagesOrganise->getDetails(['slug' => $slug]) ['Resultat'] ['type'];

        $libelle = $voyagesOrganise->getDetails(['slug' => $slug]) ['Resultat'] ['libelle'];
        $trail->add($this->typeVoyages[$type], $this->routesPackageByType[$type]['liste']);
        $trail->add($libelle, "front_voyagecarte_details", ['slug' => $slug]);

        $detailsVoyages = $voyagesOrganise->getDetails(['slug' => $slug]);
        $_pack = array();
        $_periode = array();
        $periodes = $detailsVoyages['Resultat']['PERIODES'];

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
            'montant' => $detailsVoyages['Resultat']['prix']
        ]);
        $configAffichage = array();
        if (!is_null($WSCMS->ConfigFrontOffice()))
            $configAffichage = $WSCMS->ConfigFrontOffice()['ConfigFrontOffice'];
        $facebook = $WSCMS->ReseauxSociaux()['ReseauxSociaux']['facebook'];
        return $this->render($this->service->checkCustomTemplate('Package/reservation.html.twig'),
            [
                'details' => $detailsVoyages['Resultat'],
                'pointsventes' => $pointsventes,
                'packs' => $_pack,
                'periode' => $_periode,
                'rib' => $ModePayement['ModePayement']['CoordonnnesBancarie'],
                'rip' => $ModePayement['ModePayement']['CoordonnnesPostales'],
                'methodPayment' => $ModePayement['ModePayement']['MethodPayment'],
                'typePayment' => $ModePayement['ModePayement']['TypePayment'],
                'configAffichage' => $configAffichage,
                'facebook' => $facebook
            ]);
    }

    /**
     * @Route("/confirmation/{slug}",  name="confirmation")
     */
    public function saveReservation($slug, WSVoyagesOrganise $voyagesOrganise, Request $request, Trail $trail): Response
    {
        $type = $voyagesOrganise->getDetails(['slug' => $slug]) ['Resultat'] ['type'];

        $libelle = $voyagesOrganise->getDetails(['slug' => $slug]) ['Resultat'] ['libelle'];
        $trail->add($this->typeVoyages[$type], $this->routesPackageByType[$type]['liste']);
        $trail->add($libelle, "front_voyagecarte_details", ['slug' => $slug]);

        $detailsVoyages = $voyagesOrganise->getDetails(['slug' => $slug]);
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

        return $this->render($this->service->checkCustomTemplate('Package/succes.html.twig'),
            [
                'succes' => $res,
                'detailreservation' => $_POST,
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

        return $this->render($this->service->checkCustomTemplate('Package/reservation-content.html.twig'),
            [
                'recap' => $res,
                'detailreservation' => $_POST,
            ]
        );

    }
}
