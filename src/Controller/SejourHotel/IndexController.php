<?php

namespace App\Controller\SejourHotel;

use App\Service\Generale;
use App\Service\WSCMS;
use App\Service\WSSejourHotel;
use APY\BreadcrumbTrailBundle\BreadcrumbTrail\Trail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface as Session;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * @Route("/sejour-hotel")
 */
class IndexController extends AbstractController
{
    public function __construct(Generale $service)
    {
        $this->service = $service;
    }

    /**
     * @Route("/availability/{destination}/{checkin}/{nuitees}/{rooms}/{hotelMonde}/{source}",
     *     options={"expose"=true},
     *     name="sejour_hotel_availability",
     *     defaults={"checkin":"now","nuitees":1,"rooms":"2","destination":"all","source":"all","hotelMonde":0})
     */
    public function searchHotel(): Response
    {
        if (!$this->service->hasModule('sejour'))
            return $this->render('bundles/TwigBundle/Exception/error404.html.twig');
        return $this->render($this->service->checkCustomTemplate('SejourHotel/availability/availability.html.twig'));
    }

    /**
     * @Route("/source-typeahead-ville-hotel",
     *     name="source_typeahead_ville_hotel")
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
     * @Route("/ajax-availability",
     *     name="sejour_hotel_ajax_availability")
     */
    public function availabilityHotel(WSSejourHotel $sejourHotel): Response
    {
        return new JsonResponse($sejourHotel->HotelSearch(json_decode(base64_decode($_GET['HotelSearch']), true)));
    }

    /**
     * @Route("/verif-couponreduction/{code}/{amount}",
     *     options={"expose"=true},
     *     name="verif_couponreduction")
     */
    public function verifCouponReduction($code, $amount, WSCMS $WSCMS): Response
    {
        return new JsonResponse($WSCMS->CouponReduction(['code' => $code, 'montant' => $amount, 'produit' => 'SHT']));
    }

    /**
     * @Route("/pre-booking",
     *     options={"expose"=true},
     *     name="pre_booking")
     */
    public function preBooking(WSSejourHotel $sejourHotel): Response
    {
        $Request = json_decode(base64_decode($_GET['BookingCreation']), true);
        $BookingCreation = $sejourHotel->BookingCreation($Request);
        $BookingCreation['Request'] = $Request;
        return new JsonResponse($BookingCreation);
    }

    /**
     * @Route("/tarif-dispo",
     *     options={"expose"=true},
     *     name="tarif_dispo")
     */
    public function tarifDispo(WSSejourHotel $sejourHotel, WSCMS $WSCMS, Trail $trail, Session $session, Request $request, SluggerInterface $slugger): Response
    {
        $Request = json_decode(base64_decode($_POST['BookingCreation']), true);

        if (isset($Request['Request']))
            $Request = $Request['Request'];
        $BookingCreation = $sejourHotel->BookingCreation($Request);

        $trail->add('Liste Hôtels', 'sejour_hotel_availability', $session->get('last_route_params.sejour_hotel_availability', []));
        if (isset($Request['name_hotel']))
            $trail->add($Request['name_hotel'], 'details_hotel', $Request['params_route_details_hotel']);
        elseif (!isset($BookingCreation['Error']))
            $trail->add($BookingCreation['BookingCreation']['Hotel']['Name'], 'details_hotel', [
                'id' => $BookingCreation['BookingCreation']['Hotel']['Id'],
                'slug' => $slugger->slug($BookingCreation['BookingCreation']['Hotel']['Name'])->lower(),
                'checkin' => $BookingCreation['BookingCreation']['CheckIn'],
                'nuitees' => (new \DateTime($BookingCreation['BookingCreation']['CheckIn']))->diff(new \DateTime($BookingCreation['BookingCreation']['CheckOut']))->d,
                'city' => $BookingCreation['BookingCreation']['Hotel']['City']['Id'],
                'source' => $BookingCreation['BookingCreation']['Source'],
            ]);

        if (!$Request['HotelBooking']['PreBooking'] and !isset($BookingCreation['Error'])) {
            $idbook = $BookingCreation['BookingCreation']['Id'];
            $route_confir = $this->generateUrl('confirmation_sejour', ['id' => $idbook], 0);
            $url_echec = $this->generateUrl('echec_sejour', [], 0);

            if (isset($Request['name_hotel'])) {
                $BookingCreation['params_route_details_hotel'] = $Request['params_route_details_hotel'];
                $BookingCreation['name_hotel'] = $Request['name_hotel'];
            }

            $session->set('BookingDetails#' . $idbook, $BookingCreation);
            if ($BookingCreation['BookingCreation']['PaymentOnline'])
                return $this->redirect("{$_SERVER['DOMAINE_BACK']}/payment-electronique/2/{$idbook}/SHT?url_succes=$route_confir&url_echec=$url_echec&configPayement={$Request['HotelBooking']['ConfigurationPayement']}");

            return $this->redirect($route_confir);
        }

        $BookingCreation['ConfigurationPayement'] = $WSCMS->ConfigurationPayement()['ConfigurationPayement'];
        $BookingCreation['Request'] = $Request;

        if ($request->isXmlHttpRequest())
            return new JsonResponse($BookingCreation);

        if (isset($BookingCreation['Error'])) {
            $this->addFlash('danger', "Une erreur est survenue lors du traitement de votre demande.<span style='color: red' title='{$BookingCreation['Error']}'>:(</span>");
            return $this->redirect($_SERVER['HTTP_REFERER']);
        }

        return $this->render($this->service->checkCustomTemplate('SejourHotel/tarif-dispo.html.twig'), $BookingCreation);
    }

    /**
     * @Route("/tarif-dispo-v2",
     *     options={"expose"=true},
     *     name="tarif_dispo_v2")
     */
    public function tarifDispoV2(WSSejourHotel $sejourHotel, Trail $trail, Session $session): Response
    {
        $BookingCreation = json_decode(base64_decode($_POST['BookingCreation']), true);
        $Request = $BookingCreation['Request'];
        $trail->add('Liste Hôtels', 'sejour_hotel_availability', $session->get('last_route_params.sejour_hotel_availability', []));

        if (isset($Request['name_hotel']))
            $trail->add($Request['name_hotel'], 'details_hotel', $Request['params_route_details_hotel']);

        if (!$Request['HotelBooking']['PreBooking']) {
            $BookingCreation = $sejourHotel->BookingCreation($Request);
            $idbook = $BookingCreation['BookingCreation']['Id'];
            $route_confir = $this->generateUrl('confirmation_sejour', ['id' => $idbook], 0);
            $url_echec = $this->generateUrl('echec_sejour', [], 0);

            if (isset($Request['name_hotel'])) {
                $BookingCreation['params_route_details_hotel'] = $Request['params_route_details_hotel'];
                $BookingCreation['name_hotel'] = $Request['name_hotel'];
            }

            if ($BookingCreation['BookingCreation']['PaymentOnline'])
                return $this->redirect("{$_SERVER['DOMAINE_BACK']}/payment-electronique/2/{$idbook}/SHT?url_succes=$route_confir&url_echec=$url_echec");

            return $this->redirect($route_confir);
        }

        return $this->render($this->service->checkCustomTemplate('SejourHotel/tarif-dispo.html.twig'), $BookingCreation);
    }

    /**
     * @Route("/confirmation/{id}",
     *     options={"expose"=true},
     *     name="confirmation_sejour")
     */
    public function confirmation($id, WSSejourHotel $sejourHotel, Trail $trail, Session $session, SluggerInterface $slugger): Response
    {
        $BookingDetails = $sejourHotel->BookingDetails(["Booking" => $id]);
        $BookingDetails['BookingCreation'] = $BookingDetails['Booking'];
        unset($BookingDetails['Booking']);

        if (isset($BookingDetails['BookingCreation']['DetailsPayement']['Success'])) {
            $this->addFlash('success', $BookingDetails['BookingCreation']['DetailsPayement']['Success']);
            unset($BookingDetails['BookingCreation']['DetailsPayement']['Success']);
        } elseif (isset($BookingDetails['BookingCreation']['DetailsPayement']['Echec']))
            return $this->redirectToRoute('echec_sejour', [
                'detailsPayement' => base64_encode(json_encode($BookingDetails['BookingCreation']['DetailsPayement']))
            ]);

        $trail->add('Liste Hôtels', 'sejour_hotel_availability', $session->get('last_route_params.sejour_hotel_availability', []));
        $trail->add($BookingDetails['BookingCreation']['Hotel']['Name'], 'details_hotel', [
            'id' => $BookingDetails['BookingCreation']['Hotel']['Id'],
            'slug' => $slugger->slug($BookingDetails['BookingCreation']['Hotel']['Name'])->lower(),
            'checkin' => $BookingDetails['BookingCreation']['CheckIn'],
            'nuitees' => (new \DateTime($BookingDetails['BookingCreation']['CheckIn']))->diff(new \DateTime($BookingDetails['BookingCreation']['CheckOut']))->d,
            'city' => $BookingDetails['BookingCreation']['Hotel']['City']['Id'],
            'source' => $BookingDetails['BookingCreation']['Source'],
        ]);

        return $this->render($this->service->checkCustomTemplate('SejourHotel/confirmation.html.twig'), $BookingDetails);
    }

    /**
     * @Route("/echec/{detailsPayement}",
     *     name="echec_sejour",
     *     defaults={"detailsPayement"=null}
     * )
     */
    public function echec($detailsPayement): Response
    {
        if ($detailsPayement) {
            $detailsPayement = json_decode(base64_decode($detailsPayement), true);
            $this->addFlash('danger', $detailsPayement['Echec']);
            unset($detailsPayement['Echec']);
        } else
            $detailsPayement = [];

        return $this->render($this->service->checkCustomTemplate('SejourHotel/echec.html.twig'), [
            'detailsPayement' => $detailsPayement
        ]);
    }

    /**
     * @Route("/details-hotel/{city}-{id}-{slug}+{source}/{checkin}/{nuitees}/{rooms}",
     *     options={"expose"=true},
     *     name="details_hotel",
     *     defaults={"checkin":"now","nuitees":1,"rooms":"2","city":"~","source":"~"})
     */
    public function detailsHotel($id, $source, $city, WSSejourHotel $sejourHotel, Trail $trail, Session $session): Response
    {
        $trail->add('Liste Hôtels', 'sejour_hotel_availability', $session->get('last_route_params.sejour_hotel_availability', []));
        $prm = ["Hotel" => $id, "Source" => $source == "~" ? "all" : $source];
        if ($source != '~' && $city != '~')
            $prm['XMLCity'] = $city;

        $HotelDetail = $sejourHotel->HotelDetail($prm);
        $params['HotelDetail'] = $HotelDetail['HotelDetail'];

        if (isset($_POST['BookingCreation'])) {
            $params['BookingDetails'] = json_decode(base64_decode($_POST['BookingCreation']), true);
            /*  dd($params['BookingDetails']);*/
            $params['Request'] = $_POST['BookingCreation'];
        }

        return $this->render($this->service->checkCustomTemplate('SejourHotel/details-hotel.html.twig'), $params);
    }
}
