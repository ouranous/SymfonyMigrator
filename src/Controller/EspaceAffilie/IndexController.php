<?php

namespace App\Controller\EspaceAffilie;

use App\Service\Generale;
use App\Service\WSCMS;
use App\Service\WSEspaceAffilie;
use App\Service\WSSejourHotel;
use App\Service\WSVoyagesOrganise;
use App\Twig\Extension\GeneraleExtension;
use APY\BreadcrumbTrailBundle\BreadcrumbTrail\Trail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Constraints\Date;

/**
 * @Route("/espace-affilie" ,name="espace_affilie_")
 */
class IndexController extends AbstractController
{
    public function __construct(Generale $service, WSSejourHotel $sejourHotel, GeneraleExtension $extension)
    {
        $this->service = $service;
        $this->sejourHotel = $sejourHotel;
        $this->extension = $extension;
    }

    /**
     * @Route("/solde", name="solde")
     */
    public function solde(WSEspaceAffilie $affilie): Response
    {
        $solde = $affilie->Solde();
        $this->get('session')->set('solde', $solde);
        return new JsonResponse($solde);
    }

    /**
     * @Route("/reservations/sejour/{archive}", name="reservations" , defaults={"archive":0})
     * @Route("/archive/reservations/sejour/{archive}", name="reservations_archive" , defaults={"archive":1})
     */
    public function reservationsSH($archive, WSEspaceAffilie $affilie): Response
    {
        $endpoint = $archive ? json_decode($_SERVER['DOMAINE_ARCHIVE'], true)['url'] : null;
        if (isset($_GET['request']))
            return new JsonResponse($affilie->Reservations(json_decode(base64_decode($_GET['request']), true), $endpoint));

        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/ReservationSHT/reservations.html.twig'), [
            'hotels' => /*isset($WSCMS->Hotel()['Hotels']) ? $WSCMS->Hotel()['Hotels'] :*/ [],
            'archive' => $archive
        ]);
    }

    /**
     * @Route("/reservation/sejour/detail/{id}/{archive}", name="reservation_detail" , defaults={"archive":0})
     * @Route("/archive/reservation/sejour/detail/{id}/{archive}", name="reservation_detail_archive" , defaults={"archive":1})
     */
    public function detailsReservationsSH($id, $archive, WSSejourHotel $hotel, Trail $trail): Response
    {
        $trail->add('Liste Réservations', 'espace_affilie_reservations');

        $endpoint = $archive ? json_decode($_SERVER['DOMAINE_ARCHIVE'], true)['url'] : null;

        $detailReservation = $hotel->BookingDetails(["Booking" => $id], $endpoint);

        if (isset($detailReservation['Error'])) {
            $this->addFlash('danger', $detailReservation['Error']);
            return $this->redirectToRoute('espace_affilie_reservations');
        }

        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/ReservationSHT/details-reservation.html.twig'), [
            'details' => isset($detailReservation['Booking']) ? $detailReservation['Booking'] : [],
            'archive' => $archive
        ]);
    }

    /**
     * @Route("/reservations/transfert", name="reservations_transfert")
     */
    public function reservationsT(WSEspaceAffilie $affilie): Response
    {
        if (isset($_GET['request']))
            return new JsonResponse($affilie->ReservationsT(json_decode(base64_decode($_GET['request']), true)));

        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/ReservationT/reservations.html.twig'), [
            'hotels' => [],
        ]);
    }

    /**
     * @Route("/reservation/transfert/detail/{id}", name="detail_reservation_transfert")
     */
    public function detailsReservationsT($id, WSEspaceAffilie $affilie, Trail $trail , Request $request): Response
    {

        $trail->add('Liste Réservations', 'espace_affilie_reservations_transfert');

        $detailReservation = $affilie->DetailsReservationsTransfert($id)['Book'];

     /*   dd($id,$detailReservation);*/
        if (isset($detailReservation['Error'])) {
            $this->addFlash('danger', $detailReservation['Error']);
            return $this->redirectToRoute('espace_affilie_reservations_transfert');
        }

        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/ReservationT/details-reservation.html.twig'), [
            'details' => $detailReservation,

        ]);
    }

    /**
     * @Route("/reservation/sejour/send-request-cancellation/{id}/{archive}", name="reservation_send_request_cancellation" , defaults={"archive":0})
     * @Route("/archive/reservation/sejour/send-request-cancellation/{id}/{archive}", name="reservation_send_request_cancellation_archive" , defaults={"archive":1})
     */
    public function sendRequestCancellation($id, $archive, WSSejourHotel $hotel): Response
    {
        $endpoint = $archive ? json_decode($_SERVER['DOMAINE_ARCHIVE'], true)['url'] : null;
        $res = $hotel->SendRequestCancellation([
            'id' => $id,
            'description' => $_POST['description']
        ], $endpoint)['SendRequestCancellation'];
        $this->addFlash($res['ok'] ? 'success' : 'danger', $res['message']);
        return $this->redirect($_SERVER['HTTP_REFERER']);
        #return $this->redirectToRoute('espace_affilie_reservation_detail', ['id' => $id]);
    }

    /**
     * @Route("/reservation/voyages/send-request-cancellation/{id}", name="reservation_send_request_cancellation_vo")
     */
    public function sendRequestCancellationVO($id, WSVoyagesOrganise $voyage): Response
    {

        $res = $voyage->SendRequestCancellation([
            'id' => $id,
            'description' => $_POST['description']
        ],null)['SendRequestCancellation'];

        $this->addFlash($res['ok'] ? 'success' : 'danger', $res['message']);
        return $this->redirect($_SERVER['HTTP_REFERER']);
        #return $this->redirectToRoute('espace_affilie_reservation_detail', ['id' => $id]);
    }

    /**
     * @Route("/reservations/circuits/{type}/{themes}", name="reservations_circuitorganise", defaults={"type":"3,4","themes":null})
     * @Route("/reservations/croisieres/{type}/{themes}", name="reservations_croisieres", defaults={"type":5,"themes":null})
     * @Route("/reservations/voyages/{type}/{themes}", name="reservations_voyageorganise", defaults={"type":"1,2","themes":null})
     * @Route("/reservations/omra/{type}/{themes}", name="reservations_omraorganise", defaults={"type":"6,7","themes":null})
     * @Route("/reservations/package/{type}/{themes}", name="reservations_package", defaults={"type":"package","themes":null})
     */
    public function reservationsVO($type, $themes, WSEspaceAffilie $affilie, Request $request): Response
    {
        if (isset($_GET['request']))
            if ($type == 'package')
                return new JsonResponse($affilie->ReservationsPackage(json_decode(base64_decode($_GET['request']), true)));
            else
                return new JsonResponse($affilie->ReservationsVO(json_decode(base64_decode($_GET['request']), true)));

        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/ReservationVO/reservations.html.twig'), [
            'type' => $type,
            'themes' => $themes
        ]);
    }

    /**
     * @Route("/reservation/circuits/detail/{id}", name="reservation_detail_circuitorganise")
     * @Route("/reservation/croisieres/detail/{id}", name="reservation_detail_croisieres")
     * @Route("/reservation/voyages/detail/{id}", name="reservation_detail_voyageorganise")
     * @Route("/reservation/omra/detail/{id}", name="reservation_detail_omraorganise")
     * @Route("/reservation/package/detail/{id}", name="reservation_detail_package")
     */
    public function detailsReservationsVO($id, WSEspaceAffilie $affilie, Trail $trail, Request $request): Response
    {
        if ($request->get('_route') == 'espace_affilie_reservation_detail_package')
            $detailReservation = $affilie->DetailsReservationsPackage($id)['Book'];
        else
            $detailReservation = $affilie->DetailsReservationsVO($id)['Book'];

        $trail->add('Liste Réservations', str_replace('reservation_detail_', 'reservations_', $request->get('_route')));

        if (isset($detailReservation['Error'])) {
            $this->addFlash('danger', $detailReservation['Error']);
            return $this->redirectToRoute('espace_affilie_reservations_voyageorganise');
        }

        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/ReservationVO/details-reservation.html.twig'), [
            'details' => $detailReservation
        ]);
    }

    /**
     * @Route("/load-demande-annulation/{id}/{code}/{archive}", name="load_demande_annulation" , defaults={"archive":0})
     * @Route("/load-demande-annulation/{id}/{code}/{archive}", name="load_demande_annulation_archive" , defaults={"archive":1})
     */
    public function loadDemandeAnnulation($id,$code, $archive): Response
    {

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "{$this->service->domaineBack($archive?'DOMAINE_ARCHIVE':null)}/espace_amicale/load-demande-annulation/$id/$code");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
       // curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // local ...
        $output = curl_exec($ch);
        curl_close($ch);
        return new Response($output);
    }

    /**
     * @Route("/annulation-reservation-sht/{id}/{archive}", name="annulation_reservation_sht" , defaults={"archive":0})
     * @Route("/archive/annulation-reservation-sht/{id}/{archive}", name="annulation_reservation_sht_archive" , defaults={"archive":1})
     */
    public function annulationRreservationSHT($id, $archive, Request $request): Response
    {

        $endpoint = $archive ? json_decode($_SERVER['DOMAINE_ARCHIVE'], true)['url'] : null;
        $bookingCancellation = $this->sejourHotel->BookingCancellation(['Booking' => $id, 'OnlyCancellationFees' => isset($_GET['only-cancellation-fees'])], $endpoint);

        $error = null;
        if (isset($bookingCancellation["ErrorMessage"]["Description"]))
            $error = $bookingCancellation["ErrorMessage"]["Description"];

        if (isset($bookingCancellation["Erreur"]))
            $error = $bookingCancellation["Erreur"];

        if ($request->isXmlHttpRequest()) {
            if ($error)
                return new JsonResponse(['error' => "<p color='red'>$error</p>"]);

            $deviseAgence = $this->get('session')->get('devise-agence');
            $fee = number_format($bookingCancellation["BookingCancellation"]["Fee"], $deviseAgence['scale'], ',', ' ');
            return new JsonResponse(['frais' => "<b>Frais d'annulation : </b>$fee {$deviseAgence['symbole']}"]);
        }

        if ($error)
            $this->addFlash('danger', $error);
        return $this->redirect($_SERVER['HTTP_REFERER']);
        #return $this->redirectToRoute('espace_affilie_reservation_detail', ['id' => $id]);
    }

    /**
     * @Route("/factures/{archive}", name="factures" , defaults={"archive":0})
     * @Route("/archive/factures/{archive}", name="factures_archive" , defaults={"archive":1})
     */
    public function facteurs($archive, WSEspaceAffilie $WSEspaceAffelie): Response
    {
        $client = $this->get('session')->get('client');
        $endpoint = $archive ? json_decode($_SERVER['DOMAINE_ARCHIVE'], true)['url'] : null;

        if (isset($client["amicale"]["configs"]["HIDE_LIST_FACTURE"]) && strtoupper($client["amicale"]["configs"]["HIDE_LIST_FACTURE"]) == "TRUE") {
            $this->addFlash('danger', 'accès refusé');
            return $this->render('bundles/TwigBundle/Exception/error404.html.twig');
        }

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
        $factures = $WSEspaceAffelie->Factures($params, $endpoint)['Factures'];
        //dd($factures);
        if (isset($_GET['request']))
            return new JsonResponse($WSEspaceAffelie->Factures(json_decode(base64_decode($_GET['request']), true), $endpoint));

        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/factures.html.twig'), [
            'factures' => $factures,
            'archive' => $archive
        ]);
    }

    /**
     * @Route("/reglements/{archive}", name="reglements" , defaults={"archive":0})
     * @Route("/archive/reglements/{archive}", name="reglements_archive" , defaults={"archive":1})
     */
    public function reglements($archive, WSEspaceAffilie $WSEspaceAffilie): Response
    {
        $endpoint = $archive ? json_decode($_SERVER['DOMAINE_ARCHIVE'], true)['url'] : null;

        $params = ['Paginator' => [
            'Page' => 1,
            'CountPerPage' => 10
        ],
            'Filters' => [
                'FromDate' => '',
                'ToDate' => '',
            ]];

        $reglements = $WSEspaceAffilie->Reglements($params, $endpoint)['Reglements'];
        //dd($reglements);
        if (isset($_GET['request']))
            return new JsonResponse($WSEspaceAffilie->Reglements(json_decode(base64_decode($_GET['request']), true), $endpoint));
        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/reglements.html.twig'), [
            'reglements' => $reglements,
            'archive' => $archive
        ]);
    }

    /**
     * @Route("/balance", name="balance")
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

        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/balance.html.twig'));
    }

    /**
     * @Route("/voyage", name="voyages")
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



    /**
     * @Route("/reservations/liste", name="reservations_liste")
     */
    public function reservationsListe(WSEspaceAffilie $affilie): Response
    {

        if (isset($_GET['request']))
            return new JsonResponse($affilie->ReservationsListe(json_decode(base64_decode($_GET['request']), true)));

        $utlisateurs = $affilie->Utilisateurs([]);


        return $this->render($this->service->checkCustomTemplate('EspaceAffilie/ReservationAll/reservations.html.twig'), [
            'hotels' => [],
            'utlisateurs' => isset($utlisateurs['clients']) ? $utlisateurs['clients'] : [],
        ]);
    }



}
