<?php

namespace App\Controller\EspaceAffilie;

use App\Service\Generale;
use App\Service\WSCMS;
use App\Service\WSEspaceAffilie;
use App\Service\WSSejourHotel;
use APY\BreadcrumbTrailBundle\BreadcrumbTrail\Trail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Constraints\Date;

/**
 * @Route("/espace-affilie")
 */
class IndexController extends AbstractController
{
    public function __construct(Generale $service)
    {
        $this->service = $service;
    }

    /**
     * @Route("/reservations", name="espace_affilie_reservations")
     */
    public function reservations(WSCMS $WSCMS, WSEspaceAffilie $affilie, Request $request): Response
    {
        if (isset($_GET['request']))
            return new JsonResponse($affilie->Reservations(json_decode(base64_decode($_GET['request']), true)));

        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/ReservationSHT/reservations.html.twig'), [
            'hotels' => /*isset($WSCMS->Hotel()['Hotels']) ? $WSCMS->Hotel()['Hotels'] :*/ [],
        ]);
    }

    /**
     * @Route("/reservation/detail/{id}", name="espace_affilie_reservations_detail")
     */
    public function detailsReservations($id, WSSejourHotel $hotel, Trail $trail): Response
    {
        $trail->add('Liste Réservations', 'espace_affilie_reservations');
        $detailReservation = $hotel->BookingDetails(["Booking" => $id]);
        //dd($detailReservation);
        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/ReservationSHT/details-reservation.html.twig'), [
            'details' => isset($detailReservation['Booking']) ? $detailReservation['Booking'] : [],

        ]);
    }

    /**
     * @Route("/load-demande-annulation/{id}", name="espace_affilie_load_demande_annulation")
     */
    public function loadDemandeAnnulation($id): Response
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "{$_SERVER['DOMAINE_BACK']}/espace_amicale/load-demande-annulation/$id");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        $output = curl_exec($ch);
        curl_close($ch);
        return new Response($output);
    }

    /**
     * @Route("/factures", name="espace_affilie_factures")
     */
    public function facteurs(WSEspaceAffilie $WSEspaceAffelie): Response
    {
        $params = ['Paginator' => [
            'Page' => 1,
            'CountPerPage' => 10
        ],
            'Filters' => [
                'Keyword' => '',
                'State' => '',
                'FromDate' => '',
                'ToDate' => '',
                'Facture' => '',
            ]];
        $factures = $WSEspaceAffelie->Factures($params)['Factures'];
        //dd($factures);
        if (isset($_GET['request']))
            return new JsonResponse($WSEspaceAffelie->Factures(json_decode(base64_decode($_GET['request']), true)));

        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/factures.html.twig', [
            'factures' => $factures
        ]));
        //return new JsonResponse($factures);

    }

    /**
     * @Route("/reglements", name="espace_affilie_reglements")
     */
    public function reglements(WSEspaceAffilie $WSEspaceAffilie): Response
    {
        $params = ['Paginator' => [
            'Page' => 1,
            'CountPerPage' => 10
        ],
            'Filters' => [
                'FromDate' => '',
                'ToDate' => '',
            ]];

        $reglements = $WSEspaceAffilie->Reglements($params)['Reglements'];
        //dd($reglements);
        if (isset($_GET['request']))
            return new JsonResponse($WSEspaceAffilie->Reglements(json_decode(base64_decode($_GET['request']), true)));
        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/reglements.html.twig', [
            'reglements' => $reglements,
        ]));
    }

    /**
     * @Route("/balance", name="espace_affilie_balance")
     */
    public function balanceClient(WSEspaceAffilie $WSEspaceAffilie, Request $request): Response
    {

        if ($request->isMethod('POST')) {
            $dateDebut = $request->request->get('dateDebut');
            $dateFin = $request->request->get('dateFin');


            $params = [
                'dateDebut' => $dateDebut,
                'dateFin' => $dateFin,
                'type' => $request->request->get('type'),
                'masquerLettres' => $request->request->get('masquerLettres') ? '1' : '0',
            ];
            return $this->redirect($WSEspaceAffilie->Balance($params)['route']);
        }

        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/balance.html.twig', [

        ]));
    }


    /**
     * @Route("/voyage", name="espace_affilie_voyages")
     */
    public function voyages(WSEspaceAffilie $WSEspaceAffilie): Response
    {
        $params = ['Paginator' => [
            'Page' => 1,
            'CountPerPage' => 10
        ]];
        $voyages = new JsonResponse($WSEspaceAffilie->ReservationsVO($params));

        //dd($WSEspaceAffilie->ReservationsVO($params));
        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/ReservationVO/reservations.html.twig'), [
            'voyages' => isset($WSEspaceAffilie->ReservationsVO($params)['Voyages']) ? $WSEspaceAffilie->ReservationsVO($params)['Voyages'] : [],
        ]);
    }

}
