<?php


namespace App\Controller\LocationVoiture;


use App\Service\Generale;
use App\Service\WSCMS;
use App\Service\WSLocationVoiture;
use App\Twig\Extension\GeneraleExtension;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/locationVoiture")
 */
class IndexController extends AbstractController
{
    public function __construct(Generale $service, WSLocationVoiture $WSLocationVoiture)
    {
        $this->service = $service;
        $this->WSLocationVoiture = $WSLocationVoiture;
    }

    /**
     * @Route("/availibility", name="availibility")
     */
    public function filtreLocation(Request $request, WSLocationVoiture $WSLocationVoiture): Response
    {
        $lieux = $WSLocationVoiture->LieuxPriseEnCharge();

        $lieuDepart = $request->get('lieu_depart');
        $lieuArrivee = $request->get('lieu_arrivee');
        $dateDebutFin = $request->get('date_debut_fin');
        $dateDebut = null;
        $dateFin = null;
        $modelesXml = array();
        $nbreJourLocation = null;

        if ($request->isMethod('POST')) {
            $d = explode('-', $dateDebutFin);

            $dateDebut = trim(str_replace('/', '-', $d[0]));
            $dateFin = trim(str_replace('/', '-', $d[1]));


            $nbreJourLocation = (new \DateTime($dateDebut))->diff((new \DateTime($dateFin)))->days;


            $modelesXml = $WSLocationVoiture->AvailibiltyCars([
                "dateDebut" => $dateDebut,
                "dateFin" => $dateFin,
                "temps_attente" => "0",
                "lieuDepart" => $lieuDepart,
                "lieuArrivee" => $lieuArrivee,
                "backEnd" => false,
                "idVoiture" => null,
                "source" => "all"
            ]);
        }

        return $this->render($this->service->checkCustomTemplate('LocationVoiture/availibility.html.twig'), array(
                'lieuArrivee' => $lieuArrivee,
                'lieuDepart' => $lieuDepart,
                'lieux' => $lieux,
                'dateFin' => new \DateTime($dateFin),
                'dateDebut' => new \DateTime($dateDebut),
                'modelesXml' => $modelesXml,
                'nbreJourLocation' => $nbreJourLocation,
                'dateDebutFin' => $dateDebutFin,
                'source' => 'all'
            )
        );
    }

    /**
     * @Route("/tarifs-dispo", name="tarifsDispo")
     */
    public function tarifsDispoLocation(Request $request, WSLocationVoiture $WSLocationVoiture, WSCMS $WSCMS): Response
    {
        $params = [
            "searchCode" => $request->get('searchCode'),
            "currency" => $request->get('currency'),
            "pickUpId" => $request->get('lieu_dep'),
            "dropOffId" => $request->get('lieu_arr'),
            "pickupDate" => (new \DateTime($request->get('date_dep')))->format('Y-m-d'),
            "dropoffDate" => (new \DateTime($request->get('date_arr')))->format('Y-m-d'),
            "pickupTime" => (new \DateTime($request->get('date_dep')))->format('H:i'),
            "dropoffTime" => (new \DateTime($request->get('date_arr')))->format('H:i'),
            "modelId" => $request->get('modele'),
            "source" => $request->get('source_xml')
        ];

        $checkRate = $WSLocationVoiture->CheckRate($params);

        if (isset($checkRate['Resultat']['error'])) {
            $this->addFlash('danger', $checkRate['Resultat']['error']);
            return $this->redirectToRoute('availibility');
        }
        else {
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
                'produit' => 'LV',
                'montant' => $checkRate['Resultat']['car']['totalWithoutDiscountVente'] ? $checkRate['Resultat']['car']['totalWithoutDiscountVente'] : $checkRate['Resultat']['car']['totalAmount']
            ]);

            $configAffichage = array();
            if (!is_null($WSCMS->ConfigFrontOffice()))
                $configAffichage = $WSCMS->ConfigFrontOffice()['ConfigFrontOffice'];

            $libelleLieuDep = null;
            $libelleLieuArr = null;
            foreach ($WSLocationVoiture->LieuxPriseEnCharge()['Resultat'] as $lieu) {
                if ($lieu['id'] == $request->get('lieu_dep'))
                    $libelleLieuDep = $lieu['libelle'];
                if ($lieu['id'] == $request->get('lieu_arr'))
                    $libelleLieuArr = $lieu['libelle'];
            }

            $nbreJourLocation = (new \DateTime($request->get('date_dep')))->diff((new \DateTime($request->get('date_arr'))))->days;

            $data = array();
            $data['saison_supp'] = null;
            $data['id_voiture'] = $checkRate['Resultat']['carId'];
            $data['id_client'] = $request->get('id_client');
            $data['dateDebut'] = $request->get('date_dep');
            $data['dateArrivee'] = $request->get('date_arr');
            $data['lieuDep'] = $request->get('lieu_dep');
            $data['lieuArr'] = $request->get('lieu_arr');

            $dates = array((new \DateTime($request->get('date_dep')))->format('Y-m-d'));
            for ($i = 1; $i < $nbreJourLocation; $i++) {
                $dates[] = date('Y-m-d', strtotime(end($dates) . ' +1 day'));
            }

            foreach ($dates as $date) {
                $tarifs[$date] = [
                    'tarif_voiture' => $checkRate['Resultat']['car']['totalWithoutDiscountVente'] ? $checkRate['Resultat']['car']['totalWithoutDiscountVente'] / $nbreJourLocation : $checkRate['Resultat']['car']['totalAmount'] / $nbreJourLocation,
                    'tarif_lieu_prendre' => 0,
                    'tarif_lieu_repondre' => 0,
                    'tarif_achat_voiture' => $checkRate['Resultat']['car']['totalWithoutDiscountAchat'] ? $checkRate['Resultat']['car']['totalWithoutDiscountAchat'] / $nbreJourLocation : $checkRate['Resultat']['car']['totalAchat'] / $nbreJourLocation,
                    'tarif_achat_lieu_prendre' => 0,
                    'tarif_achat_lieu_repondre' => 0,
                    'liste_supp' => null, //$option
                    'minJourLocation' => null
                ];
            }
            $data['voitureSel'] = [
                'tarifs_detaille' => $tarifs,
                'total' => [
                    'tarif_voiture' => $checkRate['Resultat']['car']['totalWithoutDiscountVente'] ? $checkRate['Resultat']['car']['totalWithoutDiscountVente'] : $checkRate['Resultat']['car']['totalAmount'],
                    'tarif_achat_voiture' => $checkRate['Resultat']['car']['totalWithoutDiscountAchat'] ? $checkRate['Resultat']['car']['totalWithoutDiscountAchat'] : $checkRate['Resultat']['car']['totalAchat'],
                    'id_supp_commun' => '',
                    'supp_commun' => null, //$supp_commun,
                    'minJourLocation' => null,
                    'tarif_lieu_prendre' => 0,
                    'tarif_achat_lieu_prendre' => 0,
                    'tarif_lieu_repondre' => 0,
                    'tarif_achat_lieu_repondre' => 0,
                    'tarif_total' => $checkRate['Resultat']['car']['totalWithoutDiscountVente'] ? $checkRate['Resultat']['car']['totalWithoutDiscountVente'] : $checkRate['Resultat']['car']['totalAmount'],
                ]
            ];
        }
        return $this->render($this->service->checkCustomTemplate('LocationVoiture/tarifsDispo.html.twig'), array(
                'source' => $request->get('source_xml'),
                'checkRate' => $checkRate,
                'lieu_depart' => $libelleLieuDep,
                'lieu_arrivee' => $libelleLieuArr,
                'dateDebut' => (new \DateTime($request->get('date_dep'))),
                'dateArrivee' => (new \DateTime($request->get('date_arr'))),
                'nbreJrsLocation' => $nbreJourLocation,
                'rib' => $ModePayement['ModePayement']['CoordonnnesBancarie'],
                'rip' => $ModePayement['ModePayement']['CoordonnnesPostales'],
                'methodPayment' => $ModePayement['ModePayement']['MethodPayment'],
                'typePayment' => $ModePayement['ModePayement']['TypePayment'],
                'pointsventes' => $pointsventes,
                'configAffichage' => $configAffichage,
                'data' => base64_encode(serialize($data)),
                'params' => $params
            )
        );
    }

    /**
     * @Route("/save-reservation-location", name="saveReservationLocation")
     */
    public function saveReservationLocation(Request $request, WSLocationVoiture $WSLocationVoiture, WSCMS $WSCMS): Response
    {
        foreach (explode('os2023-04-12', $request->get('params')) as $key => $item)
            $param[$key] = $item;

        $data = unserialize(base64_decode($request->get('data')));

        if ($request->get('optionsId')) {
            foreach (explode(',', $request->get('optionsId')) as $id => $key) {
                $options[$key] = array(
                    'Prix' => explode(',', $request->get('optionsPrice'))[$id],
                    'PrixAchat' => explode(',', $request->get('optionsPrice'))[$id],
                    'Libelle' => explode(',', $request->get('optionsName'))[$id],
                    'Supplement' => null
                );
                $supp_commun[$key] = array(
                    'supp' => null,
                    'libelle' => explode(',', $request->get('optionsName'))[$id],
                    'tarif' => explode(',', $request->get('optionsPrice'))[$id],
                    'tarif_achat' => null
                );
            }

            $data['voitureSel']['total']['tarif_voiture'] = $request->get('total') ;
            $data['voitureSel']['total']['supp_commun'] = $supp_commun;

            $dates = array((new \DateTime($param[4]))->format('Y-m-d') );
            for ($i=1;$i<$request->get('nbreJrsLocation');$i++) {
                $dates[] = date('Y-m-d', strtotime(end($dates) . ' +1 day'));
            }
            foreach ($dates as $date) {
                $data['voitureSel']['tarifs_detaille'][$date]['liste_supp'] = $options;
            }
        }

        foreach (json_decode($request->get('tarifInclus')) as $tarif) {
            $tarifCode []= $tarif->code;
        }
        foreach (json_decode($request->get('annulation')) as $annulation) {
            $annulationDescr []= $annulation->description;
        }

        $data['conducteurs'] = $request->get('conducteurs');
        $data['param'] = $param;

        $data['param']['voitureXmlName'] = $request->get('voitureXmlName');
        $data['param']['voitureXmlCategory'] = $request->get('voitureXmlCategory');
        $data['param']['optionsId'] = $request->get('optionsId');
        $data['param']['optionsName'] = $request->get('optionsName');
        $data['param']['point_vente'] = $request->get('point_vente');
        $data['payment_type'] = $request->get('payment_type');

        $data['param']['availibility'] = $request->get('availability');
        $data['param']['totalVenteXml'] = $request->get('totalVente');
        $data['param']['optionsPrices'] = $request->get('optionsPrices');
        $data['param']['optionsPriceXml'] = $request->get('optionsPriceXml');
        $data['param']['tarifInclus'] = $tarifCode;
        $data['param']['annulation'] = $annulationDescr;
        $data['param']['conditionsLocation'] = $request->get('conditionsLocation');
        $data['param']['totalOptions'] = $request->get('totalOptions');
        $data['param']['totalOptionsAchat'] = $request->get('totalOptionsAchat');
        $data['param']['logs'] = json_decode($request->get('logs'), true);

        $resultat = $WSLocationVoiture->saveCars($data);

        if (array_key_exists('errors', $resultat['Resultat'])) {
            //dd( $resultat['Resultat']['errors']);
            return $this->redirectToRoute('confirmationReservation', ['id' => $resultat['Resultat']['reservation']['id'], 'errors' => $resultat['Resultat']['errors']]);
        }

        if ($resultat['Resultat']['montantPayementElectronique'] > 0) {
            $ConfigurationPayement = $WSCMS->ConfigurationPayement()['ConfigurationPayement'];
            $route_confir = $this->generateUrl('confirmationReservation', ['id' => $resultat['Resultat']['id']], 0);
            $url_echec = $this->generateUrl('echec_sejour', [], 0);
            return $this->redirect("{$this->service->domaineBack()}/payment-electronique/2/{$resultat['Resultat']['id']}/LV?url_succes=$route_confir&url_echec=$url_echec&configPayement={$request->get('configPayement')}");
        }

        return $this->redirectToRoute('confirmationReservation', ['id' =>  $resultat['Resultat']['id']]);
    }

    /**
     * @Route("/confirmation-reservation/{id}", name="confirmationReservation")
     */
    public function confirmationReservation(Request $request, WSLocationVoiture $WSLocationVoiture, WSCMS $WSCMS, $id): Response
    {
        if ($request->get('confirm')) {
            $resultReservation = $WSLocationVoiture->ConfirmBook([
                'id' => $id,
                'confirm' => $request->get('confirm'),
                'paramsModifs' => json_decode($request->get('amp;paramsModifs'), true),
            ]);

            if (array_key_exists('id', $resultReservation['Resultat']) and $resultReservation['Resultat']['bookingProviderDetails']['detailsVoiture']['availibility'] == 1) {
                $ConfigurationPayement = $WSCMS->ConfigurationPayement()['ConfigurationPayement'];
                $route_confir = $this->generateUrl('confirmationReservation', ['id' => $id], 0);
                $url_echec = $this->generateUrl('echec_sejour', [], 0);
                return $this->redirect("{$this->service->domaineBack()}/payment-electronique/2/{$id}/LV?url_succes=$route_confir&url_echec=$url_echec&configPayement={$request->get('configPayement')}");
            }
        }

        $response = null;
        $paramsModifs = [];
        if ($request->get('errors')) {
            $response = new Response(implode('<br>', $request->get('errors')[0]));
            $response = $response->getContent();
            $paramsModifs = $request->get('errors')[1];
            // dd($paramsModifs);
            if ($paramsModifs['availibility'] == 0)
                $response = 'Désolé, la voiture est devenu sur demande. Vous ne pouvez pas payer par carte électronique.';
        }

        $reservation = $WSLocationVoiture->DetailsReservation([
            'id' => $id
        ]);

        return $this->render($this->service->checkCustomTemplate('LocationVoiture/success.html.twig'), array(
                'success' => $reservation,
                'response' => $response,
                'paramsModifs' => json_encode($paramsModifs)
            )
        );
    }
}