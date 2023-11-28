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
 * @Route("/hotel")
 */
class IndexController extends AbstractController
{
    public function __construct(Generale $service, WSCMS $cms)
    {
        $this->service = $service;
        $this->cms = $cms;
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
     * @Route("/all-hotel/{ville}/{hotel}",
     *     options={"expose"=true},
     *     name="all_hotel",defaults={"ville":"tous","hotel":"tous"})
     */
    public function getAllHotel($ville, $hotel, WSCMS $WSCMS): Response
    {
        $hotels = $WSCMS->Hotel()['Hotels'];

        if ($ville != 'tous')
            $hotels = array_filter($hotels, function ($h) use ($ville) {
                return $h['ville'] == $ville;
            });

        if ($hotel != 'tous')
            $hotels = array_filter($hotels, function ($h) use ($hotel) {
                return $h['hotel'] == $hotel;
            });

        return new JsonResponse(array_values($hotels));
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
     * @Route("/verif-couponreduction/{hotel}/{code}/{achat}/{vente}/{checkin}/{nuitees}",
     *     options={"expose"=true},
     *     name="verif_couponreduction")
     */
    public function verifCouponReduction($hotel, $code, $achat, $vente,$checkin,$nuitees, WSCMS $WSCMS): Response
    {
        return new JsonResponse($WSCMS->CouponReduction(['hotel' => $hotel, 'code' => $code, 'achat' => $achat, 'vente' => $vente, 'checkin' => $checkin, 'nuitees' => $nuitees, 'produit' => 'SHT']));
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

        if (isset($BookingCreation['Erreur'])) {
            $BookingCreation['Error'] = $BookingCreation['Erreur'];
            unset($BookingCreation['Erreur']);
        }

        if ($session->get('devise')['code'] != $session->get('devise-agence')['code'])
            $Request['HotelBooking']['Currency'] = $session->get('devise')['code'];

        if ($WSCMS->ConfigFrontOffice()['ConfigFrontOffice']['HOTEL']['EDIT_PAY_AT_HOTEL'] == 'oui')
            $Request['HotelBooking']['PayAtHotel'] = !isset($BookingCreation['Error']) ? $BookingCreation['BookingCreation']['PayAtHotel'] : 0;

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
                return $this->redirect("{$this->service->domaineBack()}/payment-electronique/2/{$idbook}/SHT?url_succes=$route_confir&url_echec=$url_echec&configPayement={$Request['HotelBooking']['ConfigurationPayement']}");

            return $this->redirect($route_confir);
        }

        $BookingCreation['ConfigurationPayement'] = $WSCMS->ConfigurationPayement()['ConfigurationPayement'];
        $BookingCreation['Request'] = $Request;

        if ($request->isXmlHttpRequest())
            return new JsonResponse($BookingCreation);

        if (isset($BookingCreation['Error']))
            return $this->render('bundles/TwigBundle/Exception/error.html.twig', [
                'title' => "Une erreur est survenue lors du traitement de votre demande",
                'message' => $BookingCreation['Error']
            ]);

        return $this->render($this->service->checkCustomTemplate('SejourHotel/tarif-dispo.html.twig'), $BookingCreation);
    }

    /**
     * @Route("/tarif-dispo-v2",
     *     options={"expose"=true},
     *     name="tarif_dispo_v2")
     */
    public function tarifDispoV2(WSSejourHotel $sejourHotel, Trail $trail, Session $session): Response
    {
        dump($_POST) . die;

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
                return $this->redirect("{$this->service->domaineBack()}/payment-electronique/2/{$idbook}/SHT?url_succes=$route_confir&url_echec=$url_echec");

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
        $BookingDetails = $sejourHotel->BookingDetails(["Booking" => $id, "dev" => false, "DisableClientVerification" => true]);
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
     * @Route("/details/{slug}/{id}-{city}-{source}/{checkin}/{nuitees}/{rooms}",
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
        $params['_destination'] = 'h-' . $HotelDetail['HotelDetail']['Id'];

        if (isset($_POST['BookingCreation'])) {
            $params['BookingDetails'] = json_decode(base64_decode($_POST['BookingCreation']), true);
            /*  dd($params['BookingDetails']);*/
            $params['Request'] = $_POST['BookingCreation'];
        }

        return $this->render($this->service->checkCustomTemplate('SejourHotel/details-hotel.html.twig'), $params);
    }

    /**
     * @Route("/calendrie-hotel/{hotel}",
     *     name="calendrie_hotel")
     */
    public function tarfJourFromFormulaireReservation($hotel, Request $request, WSSejourHotel $sejourHotel)
    {
        $date = $request->get('date');
        $begin = new \DateTime($date);
        date_modify($begin, "first day of this month");
        $end = new \DateTime($date);
        date_modify($end, "first day of next month");

        $session = $this->get('session');
        $params = array(
            'hotel' => $hotel,
            'client' => null,
            'dateDebut' => $begin->format('Y-m-d'),
            'dateFin' => $end->format('Y-m-d'),
            'devise' => $session->get('devise')['montant'],
            "scale" => $session->get('devise')['scale']
        );

        $tarifJourFromformulaire = $sejourHotel->CalendrieHotel($params);

        function getChambredouble($array)
        {
            $min = null;
            foreach ($array as $k => $a) {
                if (!is_null($min)) {
                    if ($a['accepte-double'] and $a['minPrix'] < $min['minPrix']) {
                        $min = $a;
                    }
                } else {
                    $min = $a['accepte-double'] ? $a : null;
                }
            }
            return $min;
        }

        $result = array();
        foreach ($tarifJourFromformulaire['tarifbydays']['tarifs'] as $tarifbyday) {
            $tarifs = isset($tarifbyday['promo']['minArrangement']) ? $tarifbyday['promo'] : $tarifbyday['standard'];

            if (!is_null($tarifbyday['standard'])) {
                $stopSales = $tarifbyday['stopSales']['standard'];
                if (isset($tarifbyday['stopSales']['promo']))
                    $stopSales = array_merge($stopSales, $tarifbyday['stopSales']['promo']);

                if (!empty($stopSales)) {
                    $arrinstopSales = [];
                    foreach ($stopSales as $stopSale) {

                        if ($stopSale['_end'] == $tarifbyday['dateDebut'])
                            $arrinstopSales = array_merge($arrinstopSales, $stopSale['arrangements']);
                    }
                    if (count($arrinstopSales) != 0) {
                        foreach ($tarifs['tab'] as $tab) {
                            if (!in_array($tab['id'], $arrinstopSales)) {
                                $minArr = ['id' => $tab['id'], 'code' => $tab['code']];
                            }
                        }
                    }
                }

                $item = [];
                $id = getChambredouble($tarifs['tab_ch']);

                if (is_null($id))
                    $id = current($tarifs['tab_ch'])['idChambre'];
                $id = $id['idChambre'];

                $minPrix = $tarifs['tab_ch'][$id]['minPrix'];
                $minArr = $tarifs['tab_ch'][$id]['minArr'];

                $item['arran'] = $minArr['id'];
                $item['codeArr'] = $minArr['code'];
                $item['jour'] = $tarifbyday['dateDebut'];
                $item['tarifMin'] = number_format($minPrix, $session->get('devise')['scale']);
                $item['isRetrocession'] = in_array($tarifbyday['dateDebut'], $tarifJourFromformulaire['tarifbydays']['delayRetrocessionDates']);
                $item['isStopSales'] = ($minPrix == 0);

                $result[] = $item;
            }
        }

        return new JsonResponse(array('tarifjour' => $result, 'stopsales' => []));
    }

    /**
     * @Route("/{pays}-{ville}/{hotel}/{checkin}/{nuitees}/{rooms}/{hotelMonde}/{source}",
     *     options={"expose"=true},
     *     name="sejour_hotel_availability",
     *     defaults={"checkin":"now","nuitees":1,"rooms":"2","pays":"all","ville":"all","hotel":"tous","source":"all","hotelMonde":0})
     */
    public function searchHotel($ville, $hotel, $hotelMonde): Response
    {
        if (!$this->service->hasModule('sejour')) {
            $this->addFlash('danger', 'Produit sans licence');
            return $this->render('bundles/TwigBundle/Exception/error404.html.twig');
        }

        if (!$hotelMonde)
            $villes = $this->cms->Ville()['Villes'];
        else
            $villes = $this->sejourHotel->ListCityHotel([
                'Keywords' => $ville,
                'onlySearchCity' => true
            ])['ListCityHotel'];

        $search_recommended = explode('###', $this->cms->ConfigFrontOffice()['ConfigFrontOffice']['HOTEL']['SEARCH_RECOMMENDED']);
        $search_recommended = (count($search_recommended) > 1 ? $search_recommended[1] : $search_recommended[0]);

        if ($ville == "all") {
            if (($key = array_search($search_recommended, array_column($villes, 'name'))) !== false)
                $destination = 'v-' . $villes[$key]['id'];
        } else {
            $villes = array_filter($villes, function ($item) use ($ville) {
                return $item['ville'] == $ville;
            });

            if (!empty($villes))
                $destination = 'v-' . current($villes)['id'];
        }

        if (!isset($destination) and $hotel == 'tous')
            $hotel = $search_recommended;

        if ($hotel != 'tous') {
            if (!$hotelMonde)
                $hotels = $this->cms->Hotel()['Hotels'];
            else
                $hotels = $this->sejourHotel->ListCityHotel([
                    'Keywords' => $hotel,
                    'onlySearchCity' => false
                ])['ListCityHotel'];

            if (($key = array_search($search_recommended, array_column($hotels, 'name'))) !== false)
                $destination = 'h-' . $hotels[$key]['id'];
            else {
                $hotels = array_filter($hotels, function ($item) use ($hotel) {
                    return $item['hotel'] == $hotel;
                });

                if (!empty($hotels))
                    $destination = 'h-' . current($hotels)['id'];
            }
        }

        return $this->render($this->service->checkCustomTemplate('SejourHotel/availability/availability.html.twig'), [
            '_destination' => isset($destination) ? $destination : 'v-'
        ]);
    }
}
