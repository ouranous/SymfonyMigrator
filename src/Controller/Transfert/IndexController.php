<?php

namespace App\Controller\Transfert;

use App\Service\Generale;
use App\Service\WSCMS;
use App\Service\WSSejourHotel;
use App\Service\WSTransfert;
use APY\BreadcrumbTrailBundle\BreadcrumbTrail\Trail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface as Session;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * @Route("/transfert" ,name="transfert_")
 */
class IndexController extends AbstractController
{
    public function __construct(Generale $service, WSCMS $cms)
    {
        $this->service = $service;
        $this->cms = $cms;
    }

    /**
     * @Route("/ajax-availability",
     *     name="ajax_availability")
     */
    public function availabilityCar(WSTransfert $transfert): Response
    {
        return new JsonResponse($transfert->CarsSearch(json_decode(base64_decode($_GET['TransfertSearch']), true)));
    }

    /**
     * @Route("/tarif-dispo",
     *     options={"expose"=true},
     *     name="tarif_dispo")
     */
    public function tarifDispo(WSCMS $WSCMS, WSTransfert $transfert, Trail $trail, Session $session, Request $request): Response
    {
        $trail->add('Liste Véhicules', 'transfert_availability', $session->get('last_route_params.transfert_availability', []));

        $BookingCreation = json_decode(base64_decode($_POST['BookingCreation']), true);

        $params = [
            'horaire' => $BookingCreation['CarBooking']['Horaire'],
            'passagers' => call_user_func_array('array_merge', array_map(function ($i) {
                return ["passager_{$i}_nom" => "", "passager_{$i}_prenom" => "", "passager_{$i}_codeSiege" => "A-$i"];
            }, range(1, $BookingCreation['CarBooking']['Pax']))),
            'dateDepart' => explode(' ', $BookingCreation['CarBooking']['PickupDateTimeEN'])[0],
            'heureDepart' => explode(' ', $BookingCreation['CarBooking']['PickupDateTimeEN'])[1],
            'pax' => [
                'adultes' => $BookingCreation['CarBooking']['Pax'],
                'enfants' => 0
            ],
            'PreBooking' => true
        ];

        $BookingCreation['CarBooking']['params'] = $params;
        $PreBooking = $transfert->CreateBooking($BookingCreation['CarBooking']);
        if (isset($PreBooking['Error']))
            return $this->render('bundles/TwigBundle/Exception/error.html.twig', [
                'title' => "Une erreur est survenue lors du traitement de votre demande",
                'message' => $PreBooking['Error']
            ]);

        $PreBooking = $PreBooking ['Booking'];
        $BookingCreation['PreBooking'] = $PreBooking;

        $ModePayement = $WSCMS->ModePayement([
            'produit' => 'B',
            'montant' => $PreBooking['TotalPrice']
        ]);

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

        $BookingCreation['rib'] = $ModePayement['ModePayement']['CoordonnnesBancarie'];
        $BookingCreation['rip'] = $ModePayement['ModePayement']['CoordonnnesPostales'];
        $BookingCreation['methodPayment'] = $ModePayement['ModePayement']['MethodPayment'];
        $BookingCreation['typePayment'] = $ModePayement['ModePayement']['TypePayment'];
        $BookingCreation['pointsventes'] = $pointsventes;
        $BookingCreation['ConfigurationPayement'] = $WSCMS->ConfigurationPayement()['ConfigurationPayement'];

        return $this->render($this->service->checkCustomTemplate('Transfert/tarif-dispo.html.twig'), $BookingCreation);
    }

    /**
     * @Route("/save-reservation",
     *     name="save_reservation")
     */
    public function saveReservation(WSTransfert $transfert): Response
    {
        $BookingCreation = json_decode(base64_decode($_POST['BookingCreation']), true);
        unset($BookingCreation['params']['PreBooking']);

        $Booking = $transfert->CreateBooking($BookingCreation);
        if (isset($Booking['Error']))
            return $this->render('bundles/TwigBundle/Exception/error.html.twig', [
                'title' => "Une erreur est survenue lors du traitement de votre demande",
                'message' => $Booking['Error']
            ]);

        $Booking = $Booking['Booking'];

        $route_confir = $this->generateUrl('transfert_confirmation', ['id' => $Booking['Id']], 0);
        $url_echec = $this->generateUrl('echec_sejour', [], 0);

        if ($Booking['PaymentOnline'])
            return $this->redirect("{$this->service->domaineBack()}/payment-electronique/2/{$Booking['Id']}/B?url_succes=$route_confir&url_echec=$url_echec");

        return $this->redirect($route_confir);
    }

    /**
     * @Route("/confirmation/{id}",
     *     options={"expose"=true},
     *     name="confirmation")
     */
    public function confirmation($id, WSTransfert $transfert, Trail $trail, Session $session, SluggerInterface $slugger): Response
    {
        $trail->add('Liste Véhicules', 'transfert_availability', $session->get('last_route_params.transfert_availability', []));

        $BookingDetails = $transfert->BookingDetails(["Booking" => $id]);
        return $this->render($this->service->checkCustomTemplate('Transfert/confirmation.html.twig'), $BookingDetails);
    }


    /**
     * @Route("/{id_depart}-{depart}/{id_arriver}-{arriver}/{pickup_datetime}/{passagers}/{partage}/{bagage}",
     *     options={"expose"=true},
     *     name="availability",
     *     defaults={"pickup_datetime":"now","passagers":1,"partage":0,"bagage":0})
     */
    public function searchCar(Request $request): Response
    {
        return $this->render($this->service->checkCustomTemplate('Transfert/availability/availability.html.twig'), [

        ]);
    }
}
