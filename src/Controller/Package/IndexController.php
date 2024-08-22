<?php

namespace App\Controller\Package;

use App\Service\Generale;
use App\Service\WSCMS;
use App\Service\WSEspaceAffilie;
use App\Service\WSVoyagesOrganise;
use APY\BreadcrumbTrailBundle\BreadcrumbTrail\Trail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface as Session;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/packages")
 */
class IndexController extends AbstractController
{
    public function __construct(Generale $service)
    {
        $this->service = $service;
    }

    /**
     * @Route("/list/{debut}/{fin}/{occupations}/{type}/{themes}/{destinations}/{pays}", options={"expose"=true}, name="front_package_liste", defaults={"type":1,"themes":"all","destinations":"all","pays":"all","occupations":"2","debut":"now","fin":null})
     */
    public function listPackages($debut, $fin, $occupations, $type, $themes, $destinations, $pays, Session $session, Request $request): Response
    {
        $session->set('last_route_params.front_package_liste', $request->get('_route_params'));
        if ($debut == "now")
            $debut = date('Y-m-d');
        if (!$fin)
            $fin = (new \DateTime($debut))->modify("+12 month")->format('Y-m-d');

        return $this->render($this->service->checkCustomTemplate('Package/listvoyages.html.twig'), [
            'title' => "Voyages Organisés",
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
            $_voyages['route'] = $this->get('router')->generate("front_package_details", array('slug' => $voyage['slug'], 'occupations' => $_GET['occupations']));
            $voyages['Voyage'][] = $_voyages;
        }
        $voyages['filtre'] = $listeVoyages['filtre'];
        $voyages['referentielle'] = $listeVoyages['referentielle'];
        return new JsonResponse($voyages);
    }

    /**
     * @Route("/tarifs-dispo/{slug}",  name="front_package_reservation", defaults={"slug":null})
     */
    public function reservationVoyages($slug, WSCMS $WSCMS, WSVoyagesOrganise $voyagesOrganise, Request $request, Trail $trail, Session $session): Response
    {
        $trail->add("Liste Voyages Organisés", "front_package_liste", $session->get('last_route_params.front_package_liste', []));
        $trail->add($slug, "front_package_details", ['slug' => $slug]);

        $post = $_POST;
        if ($request->isMethod('POST') && isset($_POST['data_query'])) {
           // dd($_POST['data_query']);
            //dd($post);
            $reservationPackage = $voyagesOrganise->saveReservationPackage($post);

            if (is_numeric($reservationPackage))
                return $this->redirectToRoute('confirmation_package', ['id' => $reservationPackage]);

            if (isset($reservationPackage['Error'])) {
                $this->addFlash('danger', $reservationPackage['Error']);
                return $this->redirectToRoute("front_package_details", ['slug' => $slug]);
            }
            $post = $post['data_query'];
        }
//dd($post);
        $preReservationPackage = $voyagesOrganise->saveReservationPackage(['data_query' => $post, 'preReservation' => true]);

        if (isset($preReservationPackage['Error'])) {
            $this->addFlash('danger', $preReservationPackage['Error']);
            return $this->redirect(isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '/');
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
        }, $WSCMS->PointVente(['franchis' => true])['PointsVente']);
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
     * @Route("/confirmation/{id}",  name="confirmation_package")
     */
    public function confirmation($id, WSEspaceAffilie $espaceAffilie, Trail $trail, Session $session): Response
    {
        $reservation = $espaceAffilie->DetailsReservationsPackage($id)['Book'];
        //dd($reservation);
        $trail->add("Liste Voyages Organisés", "front_package_liste", $session->get('last_route_params.front_package_liste', []));
        $trail->add($reservation['Slug'], "front_package_details", ['slug' => $reservation['Slug']]);
        return $this->render($this->service->checkCustomTemplate('Package/succes.html.twig'), [
                'reservation' => $reservation
            ]
        );
    }

    /**
     * @Route("/{slug}/{occupations}", options={"expose"=true}, name="front_package_details", defaults={"occupations":"2"})
     */
    public function detailsPackage($slug, $occupations, WSVoyagesOrganise $voyagesOrganise, WSCMS $WSCMS, Trail $trail, Session $session): Response
    {

        $detailsVoyages = $voyagesOrganise->DetailsPackage(['slug' => $slug, 'occupations' => $occupations]);

        $trail->add("Liste Voyages Organisés", "front_package_liste", $session->get('last_route_params.front_package_liste', []));

        $configAffichage = array();
        if (!is_null($WSCMS->ConfigFrontOffice()))
            $configAffichage = $WSCMS->ConfigFrontOffice()['ConfigFrontOffice'];
        $facebook = $WSCMS->ReseauxSociaux()['ReseauxSociaux']['facebook'];

        $detailsVoyages = $detailsVoyages['Resultat'];
        return $this->render($this->service->checkCustomTemplate('Package/details/details.html.twig'),
            [
                'details' => $detailsVoyages,
                'configAffichage' => $configAffichage,
                'facebook' => $facebook
            ]);

    }
}
