<?php

namespace App\Controller\SejourHotel;

use App\Service\Generale;
use App\Service\WSCMS;
use App\Service\WSSejourHotel;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/sejour-hotel")
 */
class IndexController extends AbstractController
{
    /**
     * @Route("/availability/{destination}/{checkin}/{nuitees}/{rooms}/{hotelMonde}/{source}", options={"expose"=true}, name="sejour_hotel_availability",defaults={"checkin":"now","nuitees":1,"rooms":"2","destination":"all","source":"all","hotelMonde":0})
     */
    public function searchHotel(Request $request): Response
    {
        return $this->render('SejourHotel/availability/availability.html.twig');
    }

    /**
     * @Route("/source-typeahead-ville-hotel", name="source_typeahead_ville_hotel")
     */
    public function sourceTypeaheadVilleHotel(WSSejourHotel $sejourHotel, Request $request): Response
    {
        $listCityHotel = $sejourHotel->ListCityHotel([
            'Keywords' => $_GET['Keywords'],
            'onlySearchCity' => $_GET['onlySearchCity']
        ])['ListCityHotel'];
        return new JsonResponse($listCityHotel);
    }

    /**
     * @Route("/ajax-availability", name="sejour_hotel_ajax_availability")
     */
    public function availabilityHotel(WSSejourHotel $sejourHotel): Response
    {
        return new JsonResponse($sejourHotel->HotelSearch(json_decode(base64_decode($_GET['HotelSearch']), true)));
    }

    /**
     * @Route("/tarif-dispo", options={"expose"=true}, name="tarif_dispo")
     */
    public function tarifDispo(WSSejourHotel $sejourHotel, Session $session): Response
    {
        $Request = json_decode(base64_decode($_POST['BookingCreation']), true);
        $BookingCreation = $sejourHotel->BookingCreation($Request);

        if (!$Request['HotelBooking']['PreBooking'] and !isset($BookingCreation['Error'])) {
            $idbook = $BookingCreation['BookingCreation']['Id'];
            $route_confir = $this->generateUrl('confirmation_sejour', ['id' => $idbook],0);
            $url_echec = $this->generateUrl('echec_sejour',[],0);
            $session->set('BookingDetails#' . $idbook, $BookingCreation);

            if ($BookingCreation['BookingCreation']['PaymentOnline'])
                return $this->redirect("{$_SERVER['domaine_back']}/payment-electronique/2/{$idbook}/SHT?url_succes=$route_confir&url_echec=$url_echec");

            return $this->redirect($route_confir);
        }

        $BookingCreation['Request'] = $Request;
        return $this->render('SejourHotel/tarif-dispo.html.twig', $BookingCreation);
    }

    /**
     * @Route("/confirmation/{id}", options={"expose"=true}, name="confirmation_sejour")
     */
    public function confirmation($id, Session $session): Response
    {
        $BookingDetails = $session->get("BookingDetails#$id");
        return $this->render('SejourHotel/confirmation.html.twig', $BookingDetails);
    }

    /**
     * @Route("/echec", name="echec_sejour")
     */
    public function echec(): Response
    {
        return $this->render('SejourHotel/echec.html.twig');
    }

    /**
     * @Route("/details-hotel/{id}-{source}-{slug}/{checkin}/{nuitees}/{rooms}", options={"expose"=true}, name="details_hotel",defaults={"checkin":"now","nuitees":1,"rooms":"2","source":"all"})
     */
    public function detailsHotel($id, $source, WSSejourHotel $sejourHotel): Response
    {
        $HotelDetail = $sejourHotel->HotelDetail(["Hotel" => $id, "Source" => $source]);

        return $this->render('SejourHotel/details-hotel.html.twig', [
            'HotelDetail' => $HotelDetail['HotelDetail']
        ]);
    }
}
