<?php


namespace App\Controller\Maritime;


use App\Service\Generale;
use App\Service\WSCMS;
use App\Service\WSMaritime;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\RadioType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Session\SessionInterface as Session;

/**
 * @Route("/maritime")
 */
class IndexController extends AbstractController
{
    public function __construct(Generale $service, WSMaritime $WSMaritime, Session $session, EntityManagerInterface $em)
    {
        $this->service = $service;
        $this->WSMaritime = $WSMaritime;
        $this->em = $em;
        $this->session = $session;
    }

    /**
     * @Route("/filtre", name="filtre")
     */
    public function filtreMaritime(Request $request) : Response
    {
        $ages= array();
        if ($request->get('adulte') > 0)
            for ($i = 1; $i <= $request->get('adulte'); $i++)
                $ages['adulte'][] = $request->get("age_adulte_$i");

        if ($request->get('enfant') > 0)
            for ($i = 1; $i <= $request->get('enfant'); $i++)
                $ages['enfant'][] = $request->get("age_enfant_$i");

        if ($request->get('bebe') > 0)
            for ($i = 1; $i <= $request->get('bebe'); $i++)
                $ages['bebe'][] = $request->get("age_bebe_$i");

        $this->session->set('date_aller', (new \DateTime('now'))->format('d/m/Y'));
        $this->session->set('date_retour', (new \DateTime('tomorrow'))->format('d/m/Y'));
        if ($request->isMethod('POST')) {
            $this->session->set('route_aller', $request->get('route_aller'));
            $this->session->set('route_retour', $request->get('route_retour'));
            $this->session->set('adulte', $request->get('adulte'));
            $this->session->set('enfant', $request->get('enfant'));
            $this->session->set('bebe', $request->get('bebe'));
            $this->session->set('chien', $request->get('chien'));
            $this->session->set('chat', $request->get('chat'));
            $this->session->set('vehicules', $request->get('vehicules'));
            $this->session->set('lengths', $request->get('lengths'));
            $this->session->set('interval', $request->get('interval'));
            $this->session->set('date_aller', $request->get('date_aller'));
            $this->session->set('type', $request->get('type'));
            $this->session->set('date_retour', $request->get('date_retour'));
            $this->session->set('myGNV', $request->get('myGNV'));
            $this->session->set('coupon', $request->get('coupon'));
            $this->session->set('ages', $ages);

            if ($request->get('type') == 'retour-differt') {
                $this->session->set('adulte_differt', $request->get('adulte_differt'));
                $this->session->set('enfant_differt', $request->get('enfant_differt'));
                $this->session->set('bebe_differt', $request->get('bebe_differt'));
                $this->session->set('chien_differt', $request->get('chien_differt'));
                $this->session->set('chat_differt', $request->get('chat_differt'));
                $this->session->set('vehicules_differt', $request->get('vehicules_differt'));
                $this->session->set('lengths_differt', $request->get('lengths_differt'));
            }
            return $this->redirectToRoute('liste_ajax');
        }
    }


    /**
     * @Route("/liste-ajax", name="liste_ajax")
     */
    public function listeAjax(Request $request, WSMaritime $WSMaritime): Response
    {
        $error = null;
        $sailings = null;
        $fraisServiceFour = array();

        $params = [
            'route_aller' => $this->session->get('route_aller'),
            'route_retour' => $this->session->get('route_retour'),
            'adulte' => $this->session->get('adulte'),
            'enfant' => $this->session->get('enfant'),
            'bebe' => $this->session->get('bebe'),
            'chien' => $this->session->get('chien'),
            'chat' => $this->session->get('chat'),
            'vehicules' => $this->session->get('vehicules'),
            'lengths' => $this->session->get('lengths'),
            'interval' => $this->session->get('interval'),
            'date_aller' => $this->session->get('date_aller'),
            'type' => $this->session->get('type'),
            'date_retour' => $this->session->get('date_retour'),
            'myGNV' => $this->session->get('myGNV'),
            'coupon' => $this->session->get('coupon'),
            'ages' => $this->session->get('ages')
        ];

        if ($this->session->get('type') == 'retour-differt') {
            $params = $params + [
                    'adulte_differt' => 'adulte_differt',
                    'enfant_differt' => 'enfant_differt',
                    'bebe_differt' => 'bebe_differt',
                    'chien_differt' => 'chien_differt',
                    'chat_differt' => 'chat_differt',
                    'vehicules_differt' => 'vehicules_differt',
                    'lengths_differt' => 'lengths_differt',
                ];
        }

        $resultat = $WSMaritime->getAvailability($params);

        if (isset($resultat['Resultat']['arrayResult']['errorMessage'])) {
            $arrayResult['error'] = $resultat['Resultat']['arrayResult']['errorMessage'];
        }
        elseif (empty($resultat['Resultat']['arrayResult'])) {
            $arrayResult = array();
        }
        else {
            $this->session->set('arrayResult', $resultat['Resultat']['arrayResult']);
            $arrayResult = $this->session->get('arrayResult');

            $fraisServiceFour = $resultat['Resultat']['fraisServiceFour'];
        }

        if ($request->isMethod('POST')) {
            $this->session->set('route_aller', $request->get('route_aller'));
            $this->session->set('route_retour', $request->get('route_retour'));
            $this->session->set('adulte', $request->get('adulte'));
            $this->session->set('enfant', $request->get('enfant'));
            $this->session->set('bebe', $request->get('bebe'));
            $this->session->set('chien', $request->get('chien'));
            $this->session->set('chat', $request->get('chat'));
            $this->session->set('vehicules', $request->get('vehicules'));
            $this->session->set('lengths', $request->get('lengths'));
            $this->session->set('interval', $request->get('interval'));
            $this->session->set('date_aller', $request->get('date_aller'));
            $this->session->set('type', $request->get('type'));
            $this->session->set('date_retour', $request->get('date_retour'));
            $this->session->set('myGNV', $request->get('myGNV'));
            $this->session->set('coupon', $request->get('coupon'));

            if ($request->get('type') == 'retour-differt') {
                $this->session->set('adulte_differt', $request->get('adulte_differt'));
                $this->session->set('enfant_differt', $request->get('enfant_differt'));
                $this->session->set('bebe_differt', $request->get('bebe_differt'));
                $this->session->set('chien_differt', $request->get('chien_differt'));
                $this->session->set('chat_differt', $request->get('chat_differt'));
                $this->session->set('vehicules_differt', $request->get('vehicules_differt'));
                $this->session->set('length_differt', $request->get('length_differt'));
            }
            return $this->redirectToRoute('liste');
        }

        $html = $this->renderView('FrontCommun/Maritime/ajax_liste.html.twig', array(
            'arrayResult' => $arrayResult,
            'error' => $error,
            '_sailings' => $sailings,
            'fraisService' => $fraisServiceFour
        ));
        return new Response($html);
    }

    /**
     * @Route("/liste", name="liste")
     */
    public function liste(Request $request, WSMaritime $WSMaritime): Response
    {
        $routes = $WSMaritime->Routes();
        $vehicules = $WSMaritime->Vehicules();

        return $this->render($this->service->checkCustomTemplate('Maritime/liste.html.twig'), [
            'routes' => $routes['Resultat'],
            'vehicules' => $vehicules['Resultat']
        ]);
    }

    /**
     * @Route("/cabine/{id}/{provider}", name="cabine_details")
     */
    public function Cabine($id, $provider, Request $request, WSMaritime $WSMaritime)
    {
        $sessionID = $this->session->get('sessionID');

        $arrayResult = $this->session->get('arrayResult');

        $sailings = $arrayResult[$id];
        $this->session->set('sailings', $sailings);

        $array['SailingID_aller'] = $sailings[0]['SailingID'];
        $array['route_aller'] = $sailings[0]['RouteCode'];
        $array['date_aller'] = $sailings[0]['DepartureDate'];
        if (isset($sailings[0]['ArrivalDate'])) {
            $array['date_aller_arriver'] = $sailings[0]['ArrivalDate'];
            $array['time_aller_arriver'] = $sailings[0]['ArrivalTime'];
        }
        $array['time_aller'] = $sailings[0]['DepartureTime'];

        if (isset($sailings[1])) {
            $array['SailingID_retour'] = $sailings[1]['SailingID'];
            $array['route_retour'] = $sailings[1]['RouteCode'];
            $array['date_retour'] = $sailings[1]['DepartureDate'];
            if (isset($sailings[1]['ArrivalDate'])) {
                $array['date_retour_arriver'] = $sailings[1]['ArrivalDate'];
                $array['time_retour_arriver'] = $sailings[1]['ArrivalTime'];
            }
            $array['time_retour'] = $sailings[1]['DepartureTime'];
        }

        $adulte = 0; $enfant = 0; $bebe = 0;
        $provider_proprietaire = reset($sailings)['provider']['name'];
        if ($provider_proprietaire == 'direct_ferries') {
            array_map(function ($index, $value) use (&$adulte, &$enfant, &$bebe) {
                switch ($value['type']) {
                    case 'Adult':
                    case 'Youth':
                        $adulte += 1;
                        break;
                    case 'Child':
                        $enfant += 1;
                        break;
                    case 'Infant':
                        $bebe += 1;
                        break;
                }
            }, array_keys(reset($sailings)['passagers']), reset($sailings)['passagers']);

            $this->session->set('adulte', $adulte);
            $this->session->set('enfant', $enfant);
            $this->session->set('bebe', $bebe);
        }

        $array['adulte'] = $this->session->get('adulte');
        $array['enfant'] = $this->session->get('enfant');
        $array['bebe'] = $this->session->get('bebe');
        $array['chien'] = $this->session->get('chien');
        $array['chat'] = $this->session->get('chat');
        $array['adulte_differt'] = $this->session->get('adulte_differt');
        $array['enfant_differt'] = $this->session->get('enfant_differt');
        $array['bebe_differt'] = $this->session->get('bebe_differt');
        $array['chien_differt'] = $this->session->get('chien_differt');
        $array['chat_differt'] = $this->session->get('chat_differt');
        $array['type'] = $this->session->get('type');
        $array['vehicules'] = $this->session->get('vehicules');
        $array['lengths'] = $this->session->get('lengths');
        $array['vehicules_differt'] = $this->session->get('vehicules_differt');
        $array['lengths_differt'] = $this->session->get('lengths_differt');
        $array['myGNV'] = $this->session->get('myGNV');
        $array['coupon'] = $this->session->get('coupon');
        $array['session'] = $sessionID;

        $param_vehicules = [
            'provider' => $provider,
            'vehicules' => $array['vehicules'],
            'vehicules_differt' => $array['vehicules_differt'],
            'array' => $array
        ];

        $vehicileByProvider = $WSMaritime->getVehicileByProvider($param_vehicules);
        $this->session->set($vehicileByProvider['Resultat']['vehicules'], $vehicileByProvider['Resultat']['vehicules_differt']);

        $vehicileByProviderDiffert = $WSMaritime->getVehicileByProvider($param_vehicules, "_differt");
        $this->session->set($vehicileByProviderDiffert['Resultat']['vehicules'], $vehicileByProviderDiffert['Resultat']['vehicules_differt']);

        $params_cabine = [
            'provider' => $provider,
            'sailings' => $sailings,
            'session' => $array
        ];

        $result_cabine = $WSMaritime->getCabineDetails($params_cabine);
        $provider_proprietaire = $result_cabine['Resultat']['provider'];
        $this->session->set('providerProprietaire', $provider_proprietaire);

        $session = $result_cabine['Resultat']['session'];

        $sailings = $result_cabine['Resultat']['sailings'];
        $this->session->set('sailings', $sailings);

        $error = null;
        if ($result_cabine['Resultat']['error']) {
            $this->addFlash('danger', $result_cabine['Resultat']['error']);
            if ($provider_proprietaire == 'direct_ferries')
                $error = "Désolé, vous ne pouvez pas continuer la réservation";
        }

        if ($request->isMethod('POST')) {
            if ($error)
                $this->addFlash('danger', $error);
            else {
                $params_meal = [
                    'provider' => $provider,
                    'session' => $session,
                    'sailings' => $sailings
                ];

                if (!is_null($request->get('index_aller'))) {

                    $result_meal = $WSMaritime->getMeals($params_meal);

                    $this->session->set('prixmeals1', $result_meal['Meals']['prixmeals1']);
                    $this->session->set('meals1', $result_meal['Meals']['meals1']);
                    $this->session->set('prixmeals2', $result_meal['Meals']['prixmeals2']);
                    $this->session->set('meals2', $result_meal['Meals']['meals2']);
                    $index_cabine = $request->get('index_aller') . ',' . $request->get('index_retour');
                    return $this->redirect($this->generateUrl('meals_details', array('cabines' => $index_cabine, 'provider' => $provider)));
                }
                else {
                    $accommodationcode['1'] = $request->get('aller');
                    if ($request->get('retour'))
                        $accommodationcode['2'] = $request->get('retour');
                    $params_price = [
                        'provider' => $provider,
                        'array' => $params_meal['session'],
                        'getPriceMeals' => false,
                        'accommodationcode' => $accommodationcode
                    ];

                    $sailings = $WSMaritime->getPrice($params_price)['Price'][0];
                    $arrayResult[$request->get('id')] = $sailings;
                    $this->session->set('arrayResult', $arrayResult);
                    $this->session->set('sailings', $sailings);
                    foreach ($sailings[0]['prices'] as $price)
                        if ($price['AccommodationCode'] == $request->get('aller'))
                            $response['prixAller'] = array('GrossTotal' => $price['GrossTotal'], 'TicketTotal' => $price['TicketTotal']);
                    if ($request->get('retour'))
                        foreach ($sailings[1]['prices'] as $price)
                            if ($price['AccommodationCode'] == $request->get('retour'))
                                $response['prixRetour'] = array('GrossTotal' => $price['GrossTotal'], 'TicketTotal' => $price['TicketTotal']);

                    return new JsonResponse($response);
                }
            }
        }

        $prices = array();
        foreach ($sailings as $k => $sailing) {
            $sort_prices = $sailing['prices'];
            usort($sort_prices, function ($a, $b) {
                return $a['TicketTotal'] > $b['TicketTotal'];
            });
            $prices[$k] = $sort_prices[0]["Index"];
        }

        $params_frais = [
            'provider' => $provider,
            'session' => $session
        ];
        $fraisService = $WSMaritime->getPriceFraisService($params_frais);

        return $this->render('FrontCommun/Maritime/cabine.html.twig', array(
            'prices' => $prices,
            'provider' => $provider,
            'mettreAJourPrix' => $provider_proprietaire == 'grimaldi',//,false
            'sailings' => $sailings,
            'fraisService' => $fraisService['Resultat'],
            'id' => $id,
        ));
    }

    /**
     * @Route("/meals-details/{cabines}/{provider}", name="meals_details")
     */
    public function Meals($cabines, $provider, Request $request, WSMaritime $WSMaritime)
    {
        $sailings = $this->session->get('sailings');

        $prixmeals1 = $this->session->get('prixmeals1');
        $meals1 = $this->session->get('meals1');
        $prixmeals2 = $this->session->get('prixmeals2');
        $meals2 = $this->session->get('meals2');
        // $sessionID = $session->get('sessionID');
        $index_cabine = explode(',', $cabines);

        $array['type'] = $this->session->get('type');
        $array['adulte'] = $this->session->get('adulte');
        $array['enfant'] = $this->session->get('enfant');
        $array['bebe'] = $this->session->get('bebe');
        $array['chien'] = $this->session->get('chien');
        $array['chat'] = $this->session->get('chat');
        $array['vehicules'] = $this->session->get('vehicules');
        $array['lengths'] = $this->session->get('lengths');
        $param_vehicules = [
            'provider' => $provider,
            'vehicules' => $array['vehicules'],
            'array' => $array
        ];
        $vehicileByProvider = $WSMaritime->getVehicileByProvider($param_vehicules);
        $this->session->set($vehicileByProvider['Resultat']['vehicules'], $vehicileByProvider['Resultat']['vehicules_differt']);

        $array['adulte_differt'] = $this->session->get('adulte_differt', $array['adulte']);
        $array['enfant_differt'] = $this->session->get('enfant_differt', $array['enfant']);
        if ($array['type'] == 'retour-differt') {
            $array['bebe_differt'] = $this->session->get('bebe_differt');
            $array['chien_differt'] = $this->session->get('chien_differt');
            $array['chat_differt'] = $this->session->get('chat_differt');
            $array['vehicules_differt'] = $this->session->get('vehicules_differt');
            $array['lengths_differt'] = $this->session->get('lengths_differt');
            $param_vehicules['vehicules_differt'] = $array['vehicules_differt'];
            $vehicileByProviderDiffert = $WSMaritime->getVehicileByProvider($param_vehicules, "_differt");
            $this->session->set($vehicileByProviderDiffert['Resultat']['vehicules'], $vehicileByProviderDiffert['Resultat']['vehicules_differt']);
        }

        if ($request->isMethod('POST')) {
            $arrayMealsAller = $request->get('meals_aller');
            $arrayMealsRetour = $request->get('meals_retour');
            $meals_aller_quantite = array();
            $meals_retour_quantite = array();

            if ($arrayMealsAller and count($arrayMealsAller) > 0) {
                foreach ($arrayMealsAller as $id) {
                    $meals_aller_quantite["meals_aller_quantite_$id"] = $request->get('meals_aller_quantite_' . $id);
                }
            }

            if ($arrayMealsRetour and count($arrayMealsRetour) > 0) {
                foreach ($arrayMealsRetour as $id) {
                    $meals_retour_quantite["meals_retour_quantite_$id"] = $request->get('meals_retour_quantite_' . $id);
                }
            }

            //$sailings = $this->session->get('sailings');

            $array['SailingID_aller'] = $sailings[0]['SailingID'];
            $array['route_aller'] = $sailings[0]['RouteCode'];
            if (isset($sailings[1])) {
                $array['SailingID_retour'] = $sailings[1]['SailingID'];
                $array['route_retour'] = $sailings[1]['RouteCode'];
                $array['date_retour'] = $sailings[1]['DepartureDate'];
                if (isset($sailings[1]['ArrivalDate'])) {
                    $array['date_retour_arriver'] = $sailings[1]['ArrivalDate'];
                    $array['time_retour_arriver'] = $sailings[1]['ArrivalTime'];
                }
                $array['time_retour'] = $sailings[1]['DepartureTime'];
            }
            if (isset($sailings[0]['ArrivalDate'])) {
                $array['date_aller_arriver'] = $sailings[0]['ArrivalDate'];
                $array['time_aller_arriver'] = $sailings[0]['ArrivalTime'];
            }
            $array['date_aller'] = $sailings[0]['DepartureDate'];
            $array['time_aller'] = $sailings[0]['DepartureTime'];
            $array['myGNV'] = $this->session->get('myGNV');
            $array['coupon'] = $this->session->get('coupon');
            $array['session'] = $this->session->get('sessionID');
            $array['type'] = $this->session->get('type');
            $mealsAller = array();
            if ($arrayMealsAller and count($arrayMealsAller) > 0) {
                $codeMeals = array_column($this->session->get('meals1'), null, 'id');
                foreach ($arrayMealsAller as $id) {
                    if ($id != "") {
                        $ligne = array();
                        $ligne['code'] = $codeMeals[$id]['code'];
                        $ligne['quantite'] = $meals_aller_quantite["meals_aller_quantite_$id"];
                        $mealsAller[] = $ligne;
                    }
                }
            }

            $mealsRetour = array();
            if ($arrayMealsRetour and count($arrayMealsRetour) > 0) {
                $codeMeals = array_column($this->session->get('meals2'), null, 'id');
                foreach ($arrayMealsRetour as $id) {
                    if ($id != "") {
                        $ligne = array();
                        $ligne['code'] = $codeMeals[$id]['code'];
                        $ligne['quantite'] = $meals_retour_quantite["meals_retour_quantite_$id"];
                        $mealsRetour[] = $ligne;
                    }
                }
            }

            $array['meals_aller'] = $mealsAller;
            $array['meals_retour'] = $mealsRetour;
            $array['sailings'] = $sailings;
            $this->session->set('meals_aller', $mealsAller);
            $this->session->set('meals_retour', $mealsRetour);

            $accommodationcode = array();

            if (isset($sailings[0]['prices'][$index_cabine[0]]['AccommodationCode']))
                $accommodationcode['1'] = $sailings[0]['prices'][$index_cabine[0]]['AccommodationCode'];
            if (isset($index_cabine[1]) and isset($sailings[1]['prices'][$index_cabine[1]]['AccommodationCode']))
                $accommodationcode['2'] = $sailings[1]['prices'][$index_cabine[1]]['AccommodationCode'];

            $params = [
                'provider' => $provider,
                'accommodationcode' => $accommodationcode,
                'details' => $array,
                'index_cabine' => $index_cabine,
                'sailings' => $sailings
            ];

            $pricesAvecMeals = $WSMaritime->getPricesAvecMeals($params);

            $this->session->set('details', $pricesAvecMeals['Prices']) ;
            return $this->redirect($this->generateUrl('maritime_details', array('provider' => $provider)));
        }

        $params_frais = [
            'provider' => $provider,
            'session' => $array
        ];
        $fraisService = $WSMaritime->getPriceFraisService($params_frais);

       /* if ($this->session->get('providerProprietaire') == 'direct_ferries') {
            $nbrPax1 = $array['adulte'] + $array['enfant'] + $array['bebe'];
            $nbrPax2 = $array['adulte'] + $array['enfant'] + $array['bebe'];
        }
        else {*/
            $nbrPax1 = $array['adulte'] + $array['enfant'];
            $nbrPax2 = $array['adulte_differt'] + $array['enfant_differt'];
        //}

        return $this->render('FrontCommun/Maritime/meals.html.twig', array(
            'nbrPax1' => $nbrPax1,
            'nbrPax2' => $nbrPax2,
            'prixmeals1' => $prixmeals1,
            'prixmeals2' => $prixmeals2,
            'index_cabines' => $index_cabine,
            'cabines' => $cabines,
            'provider' => $provider,
            'sailings' => $sailings,
            'meals1' => $meals1,
            'meals2' => $meals2,
            'fraisService' => $fraisService['Resultat'],
        ));
    }

    /**
     * @Route("/maritime_details/{provider}", name="maritime_details")
     */
    public function Details($provider, Request $request, WSMaritime $WSMaritime, WSCMS $WSCMS, EntityManagerInterface $em): Response
    {
        $mandatoryPax = array();
        $pays = array();
        $_pays = $WSCMS->Pays()['Pays'];
        foreach ($_pays as $pay)
            $pays[$pay['name']] = $pay['code'];

        $sessionID = $this->session->get('sessionID');
        $sailings = $this->session->get('details');

        $this->session->set('sailings', $sailings);

        $details = $WSMaritime->Details(['provider' => $provider])['Details'];

        $timbre = $details['timbre'];

        $adulte_ageRange = array(); $enfant_ageRange = array(); $bebe_ageRange = array();
        if (isset($sailings[0]['passagers'])) {

            foreach ($sailings[0]['passagers'] as $passager) {
                switch ($passager['type']) {
                    case 'Adult':
                    case 'Youth':
                        $adulte_ageRange[] = $passager['ageRange'];
                        break;
                    case 'Child':
                        $enfant_ageRange[] = $passager['ageRange'];
                        break;
                    case 'Infant':
                        $bebe_ageRange[] = $passager['ageRange'];
                        break;
                }
            }
        }
        if (!empty($adulte_ageRange)) {
            $adulte_ageRange =  array_values($adulte_ageRange);
            array_unshift($adulte_ageRange,"");
            unset($adulte_ageRange[0]);
        }

        if (!empty($enfant_ageRange)) {
            $enfant_ageRange =  array_values($enfant_ageRange);
            array_unshift($enfant_ageRange,"");
            unset($enfant_ageRange[0]);
        }

        if (!empty($bebe_ageRange)) {
            $bebe_ageRange =  array_values($bebe_ageRange);
            array_unshift($bebe_ageRange,"");
            unset($bebe_ageRange[0]);
        }

        $form = $this->createFormBuilder()
            ->add('nomPrenom', TextType::class, array('required' => false))
            ->add('tel', TextType::class, array(
                'required' => false
            ))
            ->add('gsm')
            ->add('adresse', TextType::class, array('required' => false))
            ->add('ville', TextType::class, array('required' => false))
            ->add('email', EmailType::class)
            ->add("gsm2")
            ->add("tel2", TextType::class, array('required' => false));

        $vehicules = array();
        $ordre = 0;
        $lengths = $this->session->get('lengths');

        foreach ($sailings[0]['prices']['details'] as $k => $vehicule) {
            if ($vehicule['Type'] == 'VE' or $vehicule['Type'] == 'MO') {
                $ordre++;
                $ligne = array();
                $ligne['libelle'] = $vehicule['CategoryDescription'];
                $ligne['quantite'] = $vehicule['Quantity'];
                $vehicules[] = $ligne;
                $form->add("vehicule_PlateNumber" . $ordre, TextType::class, array('data' => '', 'attr' => array('maxlength' => 15)));
                $form->add("vehicule_Description" . $ordre, TextType::class, array('data' => '', 'attr' => array('maxlength' => 20)));
                $form->add("vehicule_nationality" . $ordre, ChoiceType::class, array(
                    'required' => true,
                    'placeholder' => '« choisissez votre pays »',
                    'choices' => $pays,
                    'data' => ''
                ));
                $form->add("vehicule_index" . $ordre, HiddenType::class, array('data' => $vehicule['Index']));
                $form->add("vehicule_code" . $ordre, HiddenType::class, array('data' => isset($vehicule['CategoryCode']) ? $vehicule['CategoryCode'] : ''));
                $form->add("vehicule_length" . $ordre, HiddenType::class, array('data' => $lengths[$ordre - 1]));
            }
        }
        $vehicules_differt = array();
        $ordre = 0;
        $lengths = $this->session->get('lengths_differt');
        if ($this->session->get('type') == 'retour-differt') {
            foreach ($sailings[1]['prices']['details'] as $k => $vehicule) {
                if ($vehicule['Type'] == 'VE' or $vehicule['Type'] == 'MO') {
                    $ordre++;
                    $ligne = array();
                    $ligne['libelle'] = $vehicule['CategoryDescription'];
                    $ligne['quantite'] = $vehicule['Quantity'];
                    $vehicules_differt[] = $ligne;
                    $form->add("vehicule_differt_PlateNumber" . $ordre, TextType::class, array('data' => '', 'attr' => array('maxlength' => 15)));
                    $form->add("vehicule_differt_Description" . $ordre, TextType::class, array('data' => '', 'attr' => array('maxlength' => 20)));
                    $form->add("vehicule_differt_nationality" . $ordre, ChoiceType::class, array(
                        'required' => true,
                        'placeholder' => '« choisissez votre pays »',
                        'choices' => $pays,
                        'data' => ''
                    ));
                    $form->add("vehicule_differt_index" . $ordre, HiddenType::class, array('data' => $vehicule['Index']));
                    $form->add("vehicule_differt_code" . $ordre, HiddenType::class, array('data' => isset($vehicule['CategoryCode']) ? $vehicule['CategoryCode'] : ''));
                    $form->add("vehicule_differt_length" . $ordre, HiddenType::class, array('data' => $lengths[$ordre - 1]));
                }
            }
        }

        $adulte_differt = 0;
        $enfant_differt = 0;
        $bebe_differt = 0;
        $adulte_aller = 0;
        $enfant_aller = 0;
        $bebe_aller = 0;
        $adulte_retour = 0;
        $enfant_retour = 0;
        $bebe_retour = 0;
        if ($this->session->get('type') == 'retour-differt') {
            $adulte_differt = $this->session->get('adulte_differt');
            $enfant_differt = $this->session->get('enfant_differt');
            $bebe_differt = $this->session->get('bebe_differt');

            if ($this->session->get('adulte') >= $adulte_differt) {
                $adulte_aller = $this->session->get('adulte') - $adulte_differt;
                $adulte_retour = $adulte_differt;
                $mandatory = self::getMandatoryPax("A", $this->session->get('adulte_differt'));
                for ($i = 1; $i <= $this->session->get('adulte_differt'); $i++) {
                    if (isset($mandatory[$i]['Name']))
                        $mandatoryPax = $mandatory[$i];
                    $form->add("passager_adulte_differt_nom" . $i, TextType::class, array('data' => $mandatory[$i]['Name'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 20))));
                    $form->add("passager_adulte_differt_prenom" . $i, TextType::class, array('data' => $mandatory[$i]['Surname'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 15))));
                    $form->add("passager_adulte_differt_principale" . $i, RadioType::class, array('required' => false, 'label' => 'Principale', 'attr' => ['class' => 'adulte-principale']));
                    $form->add("passager_adulte_differt_pmr" . $i, CheckboxType::class, array('required' => false, 'attr' => $mandatory[$i]['PMR'], 'attr' => $mandatory[$i]['readonly'], 'label' => 'Personne à Mobilité Réduite'));
                    $form->add("passager_adulte_differt_sex" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Masculin' => 'M',
                                'Féminin' => 'F',
                            ), 'data' => $mandatory[$i]['Sex'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_adulte_differt_documentType" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'PP' => 'Passport',
                                'IC' => 'Carte d\'identité',
                            ), 'data' => '')
                    );
                    $form->add("passager_adulte_differt_documentNumber" . $i, TextType::class, array('data' => ''));
                    $form->add("passager_adulte_differt_type" . $i, HiddenType::class, array('data' => 'A'));
                    $form->add("passager_adulte_differt_nationality" . $i, ChoiceType::class, array(
                        'required' => true,
                        'placeholder' => '« choisissez votre pays »',
                        'data' => $mandatory[$i]['Nationality'],
                        'choices' => $pays,
                        'attr' => $mandatory[$i]['readonly']
                    ));
                    $form->add("passager_adulte_differt_legIndicator" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Aller Retour' => '0',
                            ), 'data' => $mandatory[$i]['LegIndicator'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_adulte_differt_dateNaissance" . $i, DateType::class, array('widget' => 'single_text',
                        'format' => 'yyyy-MM-dd', 'data' => $mandatory[$i]['DateOfBirth']));
                    $form->add("passager_adulte_differt_lieuNaissance" . $i, TextType::class, array('data' => ''));
                }
                $mandatory = self::getMandatoryPax("A", $this->session->get('adulte') - $adulte_differt);
                for ($i = 1; $i <= $this->session->get('adulte') - $adulte_differt; $i++) {
                    if (isset($mandatory[$i]['Name']))
                        $mandatoryPax = $mandatory[$i];
                    $form->add("passager_adulte_nom" . $i, TextType::class, array('data' => $mandatory[$i]['Name'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 20))));
                    $form->add("passager_adulte_prenom" . $i, TextType::class, array('data' => $mandatory[$i]['Surname'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 15))));
                    $form->add("passager_adulte_principale" . $i, RadioType::class, array('required' => false, 'label' => 'Principale', 'attr' => ['disabled' => 'true']));
                    $form->add("passager_adulte_pmr" . $i, CheckboxType::class, array('required' => false, 'attr' => $mandatory[$i]['PMR'], 'attr' => $mandatory[$i]['readonly'], 'label' => 'Personne à Mobilité Réduite'));
                    $form->add("passager_adulte_sex" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Masculin' => 'M',
                                'Féminin' => 'F',
                            ), 'data' => $mandatory[$i]['Sex'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_adulte_documentType" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Passport' => 'PP',
                                'Carte d\'identité' => 'IC',
                            ), 'data' => '')
                    );
                    $form->add("passager_adulte_documentNumber" . $i, TextType::class, array('data' => ''));
                    $form->add("passager_adulte_type" . $i, HiddenType::class, array('data' => 'A'));
                    $form->add("passager_adulte_nationality" . $i, ChoiceType::class, array(
                        'required' => true,
                        'placeholder' => '« choisissez votre pays »',
                        'data' => $mandatory[$i]['Nationality'],
                        'choices' => $pays,
                        'attr' => $mandatory[$i]['readonly']
                    ));
                    $form->add("passager_adulte_legIndicator" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Aller' => '1',
                            ), 'data' => $mandatory[$i]['LegIndicator'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_adulte_dateNaissance" . $i, DateType::class, array('widget' => 'single_text',
                        'format' => 'yyyy-MM-dd', 'data' => $mandatory[$i]['DateOfBirth']));
                    $form->add("passager_adulte_lieuNaissance" . $i, TextType::class, array('data' => ''));
                }
            } elseif ($this->session->get('adulte') < $adulte_differt) {
                $adulte_aller = $this->session->get('adulte');
                $adulte_retour = $adulte_differt - $this->session->get('adulte');
                $mandatory = self::getMandatoryPax("A", $this->session->get('adulte'));
                for ($i = 1; $i <= $this->session->get('adulte'); $i++) {
                    if (isset($mandatory[$i]['Name']))
                        $mandatoryPax = $mandatory[$i];
                    $form->add("passager_adulte_nom" . $i, TextType::class, array('data' => $mandatory[$i]['Name'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 20))));
                    $form->add("passager_adulte_prenom" . $i, TextType::class, array('data' => $mandatory[$i]['Surname'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 15))));
                    $form->add("passager_adulte_principale" . $i, RadioType::class, array('required' => false, 'label' => 'Principale', 'attr' => ['class' => 'adulte-principale']));
                    $form->add("passager_adulte_pmr" . $i, CheckboxType::class, array('required' => false, 'attr' => $mandatory[$i]['PMR'], 'attr' => $mandatory[$i]['readonly'], 'label' => 'Personne à Mobilité Réduite'));
                    $form->add("passager_adulte_sex" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Masculin' => 'M',
                                'Féminin' => 'F',
                            ), 'data' => $mandatory[$i]['Sex'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_adulte_documentType" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Passport' => 'PP',
                                'Carte d\'identité' => 'IC',
                            ), 'data' => '')
                    );
                    $form->add("passager_adulte_documentNumber" . $i, TextType::class, array('data' => ''));
                    $form->add("passager_adulte_type" . $i, HiddenType::class, array('data' => 'A'));
                    $form->add("passager_adulte_nationality" . $i, ChoiceType::class, array(
                        'required' => true,
                        'placeholder' => '« choisissez votre pays »',
                        'data' => $mandatory[$i]['Nationality'],
                        'choices' => $pays,
                        'attr' => $mandatory[$i]['readonly']
                    ));
                    $form->add("passager_adulte_legIndicator" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Aller Retour' => '0',
                            ), 'data' => $mandatory[$i]['LegIndicator'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_adulte_dateNaissance" . $i, DateType::class, array('widget' => 'single_text',
                        'format' => 'yyyy-MM-dd', 'data' => $mandatory[$i]['DateOfBirth']));
                    $form->add("passager_adulte_lieuNaissance" . $i, TextType::class, array('data' => ''));
                }
                $mandatory = self::getMandatoryPax("A", $this->session->get('adulte_differt') - $this->session->get('adulte'));
                for ($i = 1; $i <= $this->session->get('adulte_differt') - $this->session->get('adulte'); $i++) {
                    if (isset($mandatory[$i]['Name']))
                        $mandatoryPax = $mandatory[$i];
                    $form->add("passager_adulte_differt_nom" . $i, TextType::class, array('data' => $mandatory[$i]['Name'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 20))));
                    $form->add("passager_adulte_differt_prenom" . $i, TextType::class, array('data' => $mandatory[$i]['Surname'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 15))));
                    $form->add("passager_adulte_differt_principale" . $i, RadioType::class, array('required' => false, 'label' => 'Principale', 'attr' => ['disabled' => 'true']));
                    $form->add("passager_adulte_differt_pmr" . $i, CheckboxType::class, array('required' => false, 'attr' => $mandatory[$i]['PMR'], 'attr' => $mandatory[$i]['readonly'], 'label' => 'Personne à Mobilité Réduite'));
                    $form->add("passager_adulte_differt_sex" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Masculin' => 'M',
                                'Féminin' => 'F',
                            ), 'data' => $mandatory[$i]['Sex'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_adulte_differt_documentType" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Passport' => 'PP',
                                'Carte d\'identité' => 'IC',
                            ), 'data' => '')
                    );
                    $form->add("passager_adulte_differt_documentNumber" . $i, TextType::class, array('data' => ''));
                    $form->add("passager_adulte_differt_type" . $i, HiddenType::class, array('data' => 'A'));
                    $form->add("passager_adulte_differt_nationality" . $i, ChoiceType::class, array(
                        'required' => true,
                        'placeholder' => '« choisissez votre pays »',
                        'data' => $mandatory[$i]['Nationality'],
                        'choices' => $pays,
                        'attr' => $mandatory[$i]['readonly']
                    ));
                    $form->add("passager_adulte_differt_legIndicator" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Retour' => '2',
                            ), 'data' => $mandatory[$i]['LegIndicator'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_adulte_differt_dateNaissance" . $i, DateType::class, array('widget' => 'single_text',
                        'format' => 'yyyy-MM-dd', 'data' => $mandatory[$i]['DateOfBirth']));
                    $form->add("passager_adulte_differt_lieuNaissance" . $i, TextType::class, array('data' => ''));
                }
            }
            if ($this->session->get('enfant') >= $enfant_differt) {
                $enfant_aller = $this->session->get('enfant') - $enfant_differt;
                $enfant_retour = $enfant_differt;
                $mandatory = self::getMandatoryPax("C", $this->session->get('enfant') - $enfant_differt);
                for ($i = 1; $i <= $this->session->get('enfant') - $enfant_differt; $i++) {
                    if (isset($mandatory[$i]['Name']))
                        $mandatoryPax = $mandatory[$i];
                    $form->add("passager_enfant_nom" . $i, TextType::class, array('data' => $mandatory[$i]['Name'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 20))));
                    $form->add("passager_enfant_prenom" . $i, TextType::class, array('data' => $mandatory[$i]['Surname'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 15))));
                    $form->add("passager_enfant_pmr" . $i, CheckboxType::class, array('required' => false, 'attr' => $mandatory[$i]['PMR'], 'attr' => $mandatory[$i]['readonly'], 'label' => 'Personne à Mobilité Réduite'));
                    $form->add("passager_enfant_type" . $i, HiddenType::class, array('data' => 'C'));
                    $form->add("passager_enfant_sex" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'M' => 'M',
                                'F' => 'F',
                            ), 'data' => $mandatory[$i]['Sex'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_enfant_documentType" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Passport' => 'PP',
                                'Carte d\'identité' => 'IC',
                            ), 'data' => '')
                    );
                    $form->add("passager_enfant_documentNumber" . $i, TextType::class, array('data' => ''));
                    $form->add("passager_enfant_nationality" . $i, ChoiceType::class, array(
                        'required' => true,
                        'placeholder' => '« choisissez votre pays »',
                        'data' => $mandatory[$i]['Nationality'],
                        'choices' => $pays,
                        'attr' => $mandatory[$i]['readonly']
                    ));
                    $form->add("passager_enfant_legIndicator" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Aller' => '1',
                            ), 'data' => $mandatory[$i]['LegIndicator'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_enfant_dateNaissance" . $i, DateType::class, array('widget' => 'single_text',
                        'format' => 'yyyy-MM-dd', 'data' => $mandatory[$i]['DateOfBirth']));
                    $form->add("passager_enfant_lieuNaissance" . $i, TextType::class, array('data' => ''));
                }
                $mandatory = self::getMandatoryPax("C", $this->session->get('enfant_differt'));
                for ($i = 1; $i <= $this->session->get('enfant_differt'); $i++) {
                    if (isset($mandatory[$i]['Name']))
                        $mandatoryPax = $mandatory[$i];
                    $form->add("passager_enfant_differt_nom" . $i, TextType::class, array('data' => $mandatory[$i]['Name'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 20))));
                    $form->add("passager_enfant_differt_prenom" . $i, TextType::class, array('data' => $mandatory[$i]['Surname'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 15))));
                    $form->add("passager_enfant_differt_pmr" . $i, CheckboxType::class, array('required' => false, 'attr' => $mandatory[$i]['PMR'], 'attr' => $mandatory[$i]['readonly'], 'label' => 'Personne à Mobilité Réduite'));
                    $form->add("passager_enfant_differt_type" . $i, HiddenType::class, array('data' => 'C'));
                    $form->add("passager_enfant_differt_sex" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'M' => 'M',
                                'F' => 'F',
                            ), 'data' => $mandatory[$i]['Sex'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_enfant_differt_documentType" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Passport' => 'PP',
                                'Carte d\'identité' => 'IC',
                            ), 'data' => '')
                    );
                    $form->add("passager_enfant_differt_documentNumber" . $i, TextType::class, array('data' => ''));
                    $form->add("passager_enfant_differt_nationality" . $i, ChoiceType::class, array(
                        'required' => true,
                        'placeholder' => '« choisissez votre pays »',
                        'data' => $mandatory[$i]['Nationality'],
                        'choices' => $pays,
                        'attr' => $mandatory[$i]['readonly']
                    ));
                    $form->add("passager_enfant_differt_legIndicator" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Aller Retour' => '0',
                            ), 'data' => $mandatory[$i]['LegIndicator'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_enfant_differt_dateNaissance" . $i, DateType::class, array('widget' => 'single_text',
                        'format' => 'yyyy-MM-dd', 'data' => $mandatory[$i]['DateOfBirth']));
                    $form->add("passager_enfant_differt_lieuNaissance" . $i, TextType::class, array('data' => ''));
                }
            } elseif ($this->session->get('enfant') < $enfant_differt) {
                $enfant_aller = $this->session->get('enfant');
                $enfant_retour = $enfant_differt - $this->session->get('enfant');
                $mandatory = self::getMandatoryPax("C", $this->session->get('enfant'));
                for ($i = 1; $i <= $this->session->get('enfant'); $i++) {
                    if (isset($mandatory[$i]['Name']))
                        $mandatoryPax = $mandatory[$i];
                    $form->add("passager_enfant_nom" . $i, TextType::class, array('data' => $mandatory[$i]['Name'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 20))));
                    $form->add("passager_enfant_prenom" . $i, TextType::class, array('data' => $mandatory[$i]['Surname'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 15))));
                    $form->add("passager_enfant_pmr" . $i, CheckboxType::class, array('required' => false, 'attr' => $mandatory[$i]['PMR'], 'attr' => $mandatory[$i]['readonly'], 'label' => 'Personne à Mobilité Réduite'));
                    $form->add("passager_enfant_type" . $i, HiddenType::class, array('data' => 'C'));
                    $form->add("passager_enfant_sex" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'M' => 'M',
                                'F' => 'F',
                            ), 'data' => $mandatory[$i]['Sex'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_enfant_documentType" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Passport' => 'PP',
                                'Carte d\'identité' => 'IC',
                            ), 'data' => '')
                    );
                    $form->add("passager_enfant_documentNumber" . $i, TextType::class, array('data' => ''));
                    $form->add("passager_enfant_nationality" . $i, ChoiceType::class, array(
                        'required' => true,
                        'placeholder' => '« choisissez votre pays »',
                        'data' => $mandatory[$i]['Nationality'],
                        'choices' => $pays,
                        'attr' => $mandatory[$i]['readonly']
                    ));
                    $form->add("passager_enfant_legIndicator" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Aller Retour' => '0',
                            ), 'data' => $mandatory[$i]['LegIndicator'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_enfant_dateNaissance" . $i, DateType::class, array('widget' => 'single_text',
                        'format' => 'yyyy-MM-dd', 'data' => $mandatory[$i]['DateOfBirth']));
                    $form->add("passager_enfant_lieuNaissance" . $i, TextType::class, array('data' => ''));
                }
                $mandatory = self::getMandatoryPax("C", $this->session->get('enfant_differt') - $this->session->get('enfant'));
                for ($i = 1; $i <= $this->session->get('enfant_differt') - $this->session->get('enfant'); $i++) {
                    if (isset($mandatory[$i]['Name']))
                        $mandatoryPax = $mandatory[$i];
                    $form->add("passager_enfant_differt_nom" . $i, TextType::class, array('data' => $mandatory[$i]['Name'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 20))));
                    $form->add("passager_enfant_differt_prenom" . $i, TextType::class, array('data' => $mandatory[$i]['Surname'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 15))));
                    $form->add("passager_enfant_differt_pmr" . $i, CheckboxType::class, array('required' => false, 'attr' => $mandatory[$i]['PMR'], 'attr' => $mandatory[$i]['readonly'], 'label' => 'Personne à Mobilité Réduite'));
                    $form->add("passager_enfant_differt_type" . $i, HiddenType::class, array('data' => 'C'));
                    $form->add("passager_enfant_differt_sex" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'M' => 'M',
                                'F' => 'F',
                            ), 'data' => $mandatory[$i]['Sex'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_enfant_differt_documentType" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Passport' => 'PP',
                                'Carte d\'identité' => 'IC',
                            ), 'data' => '')
                    );
                    $form->add("passager_enfant_differt_documentNumber" . $i, TextType::class, array('data' => ''));
                    $form->add("passager_enfant_differt_nationality" . $i, ChoiceType::class, array(
                        'required' => true,
                        'placeholder' => '« choisissez votre pays »',
                        'data' => $mandatory[$i]['Nationality'],
                        'choices' => $pays,
                        'attr' => $mandatory[$i]['readonly']
                    ));
                    $form->add("passager_enfant_differt_legIndicator" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Retour' => '2',
                            ), 'data' => $mandatory[$i]['LegIndicator'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_enfant_differt_dateNaissance" . $i, DateType::class, array('widget' => 'single_text',
                        'format' => 'yyyy-MM-dd', 'data' => $mandatory[$i]['DateOfBirth']));
                    $form->add("passager_enfant_differt_lieuNaissance" . $i, TextType::class, array('data' => ''));
                }
            }

            if ($this->session->get('bebe') >= $bebe_differt) {
                $bebe_aller = $this->session->get('bebe') - $bebe_differt;
                $bebe_retour = $bebe_differt;
                $mandatory = self::getMandatoryPax("I", $this->session->get('bebe') - $bebe_differt);
                for ($i = 1; $i <= $this->session->get('bebe') - $bebe_differt; $i++) {
                    if (isset($mandatory[$i]['Name']))
                        $mandatoryPax = $mandatory[$i];
                    $form->add("passager_bebe_nom" . $i, TextType::class, array('data' => $mandatory[$i]['Name'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 20))));
                    $form->add("passager_bebe_prenom" . $i, TextType::class, array('data' => $mandatory[$i]['Surname'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 15))));
                    $form->add("passager_bebe_pmr" . $i, CheckboxType::class, array('required' => false, 'attr' => $mandatory[$i]['PMR'], 'attr' => $mandatory[$i]['readonly'], 'label' => 'Personne à Mobilité Réduite'));
                    $form->add("passager_bebe_type" . $i, HiddenType::class, array('data' => 'I'));
                    $form->add("passager_bebe_sex" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'M' => 'M',
                                'F' => 'F',
                            ), 'data' => $mandatory[$i]['Sex'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_bebe_documentType" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Passport' => 'PP',
                                'Carte d\'identité' => 'IC',
                            ), 'data' => '')
                    );
                    $form->add("passager_bebe_documentNumber" . $i, TextType::class, array('data' => ''));
                    $form->add("passager_bebe_nationality" . $i, ChoiceType::class, array(
                        'required' => true,
                        'placeholder' => '« choisissez votre pays »',
                        'data' => $mandatory[$i]['Nationality'],
                        'choices' => $pays,
                        'attr' => $mandatory[$i]['readonly']
                    ));
                    $form->add("passager_bebe_legIndicator" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Aller' => '1',
                            ), 'data' => $mandatory[$i]['LegIndicator'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_bebe_dateNaissance" . $i, DateType::class, array('widget' => 'single_text',
                        'format' => 'yyyy-MM-dd', 'data' => $mandatory[$i]['DateOfBirth']));
                    $form->add("passager_bebe_lieuNaissance" . $i, TextType::class, array('data' => ''));
                }
                $mandatory = self::getMandatoryPax("I", $this->session->get('bebe_differt'));
                for ($i = 1; $i <= $this->session->get('bebe_differt'); $i++) {
                    if (isset($mandatory[$i]['Name']))
                        $mandatoryPax = $mandatory[$i];
                    $form->add("passager_bebe_differt_nom" . $i, TextType::class, array('data' => $mandatory[$i]['Name'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 20))));
                    $form->add("passager_bebe_differt_prenom" . $i, TextType::class, array('data' => $mandatory[$i]['Surname'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 15))));
                    $form->add("passager_bebe_differt_pmr" . $i, CheckboxType::class, array('required' => false, 'attr' => $mandatory[$i]['PMR'], 'attr' => $mandatory[$i]['readonly'], 'label' => 'Personne à Mobilité Réduite'));
                    $form->add("passager_bebe_differt_type" . $i, HiddenType::class, array('data' => 'I'));
                    $form->add("passager_bebe_differt_sex" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'M' => 'M',
                                'F' => 'F',
                            ), 'data' => $mandatory[$i]['Sex'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_bebe_differt_documentType" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Passport' => 'PP',
                                'Carte d\'identité' => 'IC',
                            ), 'data' => '')
                    );
                    $form->add("passager_bebe_differt_documentNumber" . $i, TextType::class, array('data' => ''));
                    $form->add("passager_bebe_differt_nationality" . $i, ChoiceType::class, array(
                        'required' => true,
                        'placeholder' => '« choisissez votre pays »',
                        'data' => $mandatory[$i]['Nationality'],
                        'choices' => $pays,
                        'attr' => $mandatory[$i]['readonly']
                    ));
                    $form->add("passager_bebe_differt_legIndicator" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Aller Retour' => '0',
                            ), 'data' => $mandatory[$i]['LegIndicator'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_bebe_differt_dateNaissance" . $i, DateType::class, array('widget' => 'single_text',
                        'format' => 'yyyy-MM-dd', 'data' => $mandatory[$i]['DateOfBirth']));
                    $form->add("passager_bebe_differt_lieuNaissance" . $i, TextType::class, array('data' => ''));
                }
            } elseif ($this->session->get('bebe') < $bebe_differt) {
                $bebe_aller = $this->session->get('bebe');
                $bebe_retour = $bebe_differt - $this->session->get('bebe');
                $mandatory = self::getMandatoryPax("I", $this->session->get('bebe'));
                for ($i = 1; $i <= $this->session->get('bebe'); $i++) {
                    if (isset($mandatory[$i]['Name']))
                        $mandatoryPax = $mandatory[$i];
                    $form->add("passager_bebe_nom" . $i, TextType::class, array('data' => $mandatory[$i]['Name'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 20))));
                    $form->add("passager_bebe_prenom" . $i, TextType::class, array('data' => $mandatory[$i]['Surname'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 15))));
                    $form->add("passager_bebe_pmr" . $i, CheckboxType::class, array('required' => false, 'attr' => $mandatory[$i]['PMR'], 'attr' => $mandatory[$i]['readonly'], 'label' => 'Personne à Mobilité Réduite'));
                    $form->add("passager_bebe_type" . $i, HiddenType::class, array('data' => 'I'));
                    $form->add("passager_bebe_sex" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'M' => 'M',
                                'F' => 'F',
                            ), 'data' => $mandatory[$i]['Sex'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_bebe_documentType" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Passport' => 'PP',
                                'Carte d\'identité' => 'IC',
                            ), 'data' => '')
                    );
                    $form->add("passager_bebe_documentNumber" . $i, TextType::class, array('data' => ''));
                    $form->add("passager_bebe_nationality" . $i, ChoiceType::class, array(
                        'required' => true,
                        'placeholder' => '« choisissez votre pays »',
                        'data' => $mandatory[$i]['Nationality'],
                        'choices' => $pays,
                        'attr' => $mandatory[$i]['readonly']
                    ));
                    $form->add("passager_bebe_legIndicator" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Aller Retour' => '0',
                            ), 'data' => $mandatory[$i]['LegIndicator'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_bebe_dateNaissance" . $i, DateType::class, array('widget' => 'single_text',
                        'format' => 'yyyy-MM-dd', 'data' => $mandatory[$i]['DateOfBirth']));
                    $form->add("passager_bebe_lieuNaissance" . $i, TextType::class, array('data' => ''));
                }
                $mandatory = self::getMandatoryPax("I", $this->session->get('bebe_differt') - $this->session->get('bebe'));
                for ($i = 1; $i <= $this->session->get('bebe_differt') - $this->session->get('bebe'); $i++) {
                    if (isset($mandatory[$i]['Name']))
                        $mandatoryPax = $mandatory[$i];
                    $form->add("passager_bebe_differt_nom" . $i, TextType::class, array('data' => $mandatory[$i]['Name'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 20))));
                    $form->add("passager_bebe_differt_prenom" . $i, TextType::class, array('data' => $mandatory[$i]['Surname'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 15))));
                    $form->add("passager_bebe_differt_pmr" . $i, CheckboxType::class, array('required' => false, 'attr' => $mandatory[$i]['PMR'], 'attr' => $mandatory[$i]['readonly'], 'label' => 'Personne à Mobilité Réduite'));
                    $form->add("passager_bebe_differt_type" . $i, HiddenType::class, array('data' => 'I'));
                    $form->add("passager_bebe_differt_sex" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'M' => 'M',
                                'F' => 'F',
                            ), 'data' => $mandatory[$i]['Sex'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_bebe_differt_documentType" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Passport' => 'PP',
                                'Carte d\'identité' => 'IC',
                            ), 'data' => '')
                    );
                    $form->add("passager_bebe_differt_documentNumber" . $i, TextType::class, array('data' => ''));
                    $form->add("passager_bebe_differt_nationality" . $i, ChoiceType::class, array(
                        'required' => true,
                        'placeholder' => '« choisissez votre pays »',
                        'data' => $mandatory[$i]['Nationality'],
                        'choices' => $pays,
                        'attr' => $mandatory[$i]['readonly']
                    ));
                    $form->add("passager_bebe_differt_legIndicator" . $i, ChoiceType::class, array(
                            'choices' => array(
                                'Retour' => '2',
                            ), 'data' => $mandatory[$i]['LegIndicator'], 'attr' => $mandatory[$i]['readonly'])
                    );
                    $form->add("passager_bebe_differt_dateNaissance" . $i, DateType::class, array('widget' => 'single_text',
                        'format' => 'yyyy-MM-dd', 'data' => $mandatory[$i]['DateOfBirth']));
                    $form->add("passager_bebe_differt_lieuNaissance" . $i, TextType::class, array('data' => ''));
                }
            }


        } else {
            $mandatory = self::getMandatoryPax("A", $this->session->get('adulte'));
            for ($i = 1; $i <= $this->session->get('adulte'); $i++) {
                if (isset($mandatory[$i]['Name']))
                    $mandatoryPax = $mandatory[$i];
                $form->add("passager_adulte_nom" . $i, TextType::class, array('data' => $mandatory[$i]['Name'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 20))));
                $form->add("passager_adulte_prenom" . $i, TextType::class, array('data' => $mandatory[$i]['Surname'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 15))));
                $form->add("passager_adulte_principale" . $i, RadioType::class, array('required' => false, 'label' => 'Principale', 'attr' => ['class' => 'adulte-principale']));
                $form->add("passager_adulte_pmr" . $i, CheckboxType::class, array('required' => false, 'attr' => $mandatory[$i]['PMR'], 'attr' => $mandatory[$i]['readonly'], 'label' => 'Personne à Mobilité Réduite'));
                $form->add("passager_adulte_sex" . $i, ChoiceType::class, array(
                        'choices' => array(
                            'Masculin' => 'M',
                            'Féminin' => 'F',
                        ), 'data' => $mandatory[$i]['Sex'], 'attr' => $mandatory[$i]['readonly'])
                );
                $form->add("passager_adulte_documentType" . $i, ChoiceType::class, array(
                        'choices' => ($this->session->get('providerProprietaire') == 'direct_ferries') ? array('Passport' => 'PP') : array(
                            'Passport' => 'PP',
                            'Carte d\'identité' => 'IC',
                        ), 'data' => '')
                );
                $form->add("passager_adulte_documentNumber" . $i, TextType::class, array('data' => ''));
                $form->add("passager_adulte_type" . $i, HiddenType::class, array('data' => 'A'));
                $form->add("passager_adulte_nationality" . $i, ChoiceType::class, array(
                    'required' => true,
                    'placeholder' => '« choisissez votre pays »',
                    'data' => $mandatory[$i]['Nationality'],
                    'choices' => $pays,
                    'attr' => $mandatory[$i]['readonly']
                ));
                $form->add("passager_adulte_legIndicator" . $i, ChoiceType::class, array(
                        'choices' => array(
                            'Aller Retour' => '0',
                        ), 'data' => $mandatory[$i]['LegIndicator'], 'attr' => $mandatory[$i]['readonly'])
                );
                $form->add("passager_adulte_dateNaissance" . $i, DateType::class, array('widget' => 'single_text',
                    'format' => 'yyyy-MM-dd', 'data' => $mandatory[$i]['DateOfBirth'],  'attr' => $this->session->get('providerProprietaire') == 'direct_ferries' ? [
                        'min' => (new \DateTime())->modify('-' . $adulte_ageRange[$i]['to'] . ' years')->format('Y-01-01'),
                        'max' => (new \DateTime())->modify('-' . $adulte_ageRange[$i]['from'] . ' years')->format('Y-12-31'),
                    ] : []));

                $form->add("passager_adulte_lieuNaissance" . $i, TextType::class, array('data' => ''));

                if ($this->session->get('providerProprietaire') == 'direct_ferries') {
                    if (in_array('PassportStartDate', reset($sailings)['requiredPassengerInformation']) or (isset($sailings[1]) and in_array('PassportStartDate', $sailings[1]['requiredPassengerInformation'])))
                        $form->add("passager_adulte_documentDateCreation" . $i, DateType::class, array('widget' => 'single_text',
                            'format' => 'yyyy-MM-dd'));
                    if (in_array('PassportExpiryDate', reset($sailings)['requiredPassengerInformation']) or (isset($sailings[1]) and in_array('PassportExpiryDate', $sailings[1]['requiredPassengerInformation'])))
                        $form->add("passager_adulte_documentDateExpiration" . $i, DateType::class, array('widget' => 'single_text',
                            'format' => 'yyyy-MM-dd'));
                }

            }
            $mandatory = self::getMandatoryPax("C", $this->session->get('enfant'));
            for ($i = 1; $i <= $this->session->get('enfant'); $i++) {
                if (isset($mandatory[$i]['Name']))
                    $mandatoryPax = $mandatory[$i];
                $form->add("passager_enfant_nom" . $i, TextType::class, array('data' => $mandatory[$i]['Name'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 20))));
                $form->add("passager_enfant_prenom" . $i, TextType::class, array('data' => $mandatory[$i]['Surname'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 15))));
                $form->add("passager_enfant_pmr" . $i, CheckboxType::class, array('required' => false, 'attr' => $mandatory[$i]['PMR'], 'attr' => $mandatory[$i]['readonly'], 'label' => 'Personne à Mobilité Réduite'));
                $form->add("passager_enfant_type" . $i, HiddenType::class, array('data' => 'C'));
                $form->add("passager_enfant_sex" . $i, ChoiceType::class, array(
                        'choices' => array(
                            'M' => 'M',
                            'F' => 'F',
                        ), 'data' => $mandatory[$i]['Sex'], 'attr' => $mandatory[$i]['readonly'])
                );
                $form->add("passager_enfant_documentType" . $i, ChoiceType::class, array(
                        'choices' => ($this->session->get('providerProprietaire') == 'direct_ferries') ? array('Passport' => 'PP') : array(
                            'Passport' => 'PP',
                            'Carte d\'identité' => 'IC',
                        ), 'data' => '')
                );
                $form->add("passager_enfant_documentNumber" . $i, TextType::class, array('data' => ''));
                $form->add("passager_enfant_nationality" . $i, ChoiceType::class, array(
                    'required' => true,
                    'placeholder' => '« choisissez votre pays »',
                    'data' => $mandatory[$i]['Nationality'],
                    'choices' => $pays,
                    'attr' => $mandatory[$i]['readonly']
                ));
                $form->add("passager_enfant_legIndicator" . $i, ChoiceType::class, array(
                        'choices' => array(
                            'Aller Retour' => '0',
                        ), 'data' => $mandatory[$i]['LegIndicator'], 'attr' => $mandatory[$i]['readonly'])
                );
                $form->add("passager_enfant_dateNaissance" . $i, DateType::class, array('widget' => 'single_text',
                    'format' => 'yyyy-MM-dd', 'data' => $mandatory[$i]['DateOfBirth'], 'attr' => $this->session->get('providerProprietaire') == 'direct_ferries' ? [
                        'min' => (new \DateTime())->modify('-' . $enfant_ageRange[$i]['to'] . ' years')->format('Y-01-01'),
                        'max' => (new \DateTime())->modify('-' . $enfant_ageRange[$i]['from'] . ' years')->format('Y-12-31'),
                    ] : []));
                $form->add("passager_enfant_lieuNaissance" . $i, TextType::class, array('data' => ''));

                if ($this->session->get('providerProprietaire') == 'direct_ferries') {
                    if (in_array('PassportStartDate', reset($sailings)['requiredPassengerInformation']) or (isset($sailings[1]) and in_array('PassportStartDate', $sailings[1]['requiredPassengerInformation'])))
                        $form->add("passager_enfant_documentDateCreation" . $i, DateType::class, array('widget' => 'single_text',
                            'format' => 'yyyy-MM-dd'));
                    if (in_array('PassportExpiryDate', reset($sailings)['requiredPassengerInformation']) or (isset($sailings[1]) and in_array('PassportExpiryDate', $sailings[1]['requiredPassengerInformation'])))
                        $form->add("passager_enfant_documentDateExpiration" . $i, DateType::class, array('widget' => 'single_text',
                            'format' => 'yyyy-MM-dd'));
                }
            }
            $mandatory = self::getMandatoryPax("I", $this->session->get('bebe'));
            for ($i = 1; $i <= $this->session->get('bebe'); $i++) {
                if (isset($mandatory[$i]['Name']))
                    $mandatoryPax = $mandatory[$i];
                $form->add("passager_bebe_nom" . $i, TextType::class, array('data' => $mandatory[$i]['Name'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 20))));
                $form->add("passager_bebe_prenom" . $i, TextType::class, array('data' => $mandatory[$i]['Surname'], 'attr' => array_merge($mandatory[$i]['readonly'], array('maxlength' => 15))));
                $form->add("passager_bebe_pmr" . $i, CheckboxType::class, array('required' => false, 'attr' => $mandatory[$i]['PMR'], 'attr' => $mandatory[$i]['readonly'], 'label' => 'Personne à Mobilité Réduite'));
                $form->add("passager_bebe_type" . $i, HiddenType::class, array('data' => 'I'));
                $form->add("passager_bebe_sex" . $i, ChoiceType::class, array(
                        'choices' => array(
                            'M' => 'M',
                            'F' => 'F',
                        ), 'data' => $mandatory[$i]['Sex'], 'attr' => $mandatory[$i]['readonly'])
                );
                $form->add("passager_bebe_documentType" . $i, ChoiceType::class, array(
                        'choices' => ($this->session->get('providerProprietaire') == 'direct_ferries') ? array('Passport' => 'PP') : array(
                            'Passport' => 'PP',
                            'Carte d\'identité' => 'IC',
                        ), 'data' => '')
                );
                $form->add("passager_bebe_documentNumber" . $i, TextType::class, array('data' => ''));
                $form->add("passager_bebe_nationality" . $i, ChoiceType::class, array(
                    'required' => true,
                    'placeholder' => '« choisissez votre pays »',
                    'data' => $mandatory[$i]['Nationality'],
                    'choices' => $pays,
                    'attr' => $mandatory[$i]['readonly']
                ));
                $form->add("passager_bebe_legIndicator" . $i, ChoiceType::class, array(
                        'choices' => array(
                            'Aller Retour' => '0',
                        ), 'data' => $mandatory[$i]['LegIndicator'], 'attr' => $mandatory[$i]['readonly'])
                );
                $form->add("passager_bebe_dateNaissance" . $i, DateType::class, array('widget' => 'single_text',
                    'format' => 'yyyy-MM-dd', 'data' => $mandatory[$i]['DateOfBirth'], 'attr' => $this->session->get('providerProprietaire') == 'direct_ferries' ? [
                        'min' => (new \DateTime())->modify('-' . $bebe_ageRange[$i]['to'] . ' years')->format('Y-01-01'),
                        'max' => (new \DateTime())->modify('-' . $bebe_ageRange[$i]['from'] . ' years')->format('Y-12-31'),
                    ] : []));
                $form->add("passager_bebe_lieuNaissance" . $i, TextType::class, array('data' => ''));

                if ($this->session->get('providerProprietaire') == 'direct_ferries') {
                    if (in_array('PassportStartDate', reset($sailings)['requiredPassengerInformation']) or (isset($sailings[1]) and in_array('PassportStartDate', $sailings[1]['requiredPassengerInformation']))) {
                        $form->add("passager_bebe_documentDateCreation" . $i, DateType::class, array('widget' => 'single_text',
                            'format' => 'yyyy-MM-dd'/*, 'required' => in_array($sailings['']) ? true : false*/));
                    }

                    if (in_array('PassportExpiryDate', reset($sailings)['requiredPassengerInformation']) or (isset($sailings[1]) and in_array('PassportExpiryDate', $sailings[1]['requiredPassengerInformation']))) {
                        $form->add("passager_bebe_documentDateExpiration" . $i, DateType::class, array('widget' => 'single_text',
                            'format' => 'yyyy-MM-dd'));
                    }
                }
            }
        }

        $form = $form->getForm();

        $array['type'] = $this->session->get('type');
        $array['adulte'] = $this->session->get('adulte');
        $array['enfant'] = $this->session->get('enfant');
        $array['bebe'] = $this->session->get('bebe');
        $array['chien'] = $this->session->get('chien');
        $array['chat'] = $this->session->get('chat');
        $array['adulte_differt'] = $this->session->get('adulte_differt');
        $array['enfant_differt'] = $this->session->get('enfant_differt');
        $array['bebe_differt'] = $this->session->get('bebe_differt');
        $array['chien_differt'] = $this->session->get('chien_differt');
        $array['chat_differt'] = $this->session->get('chat_differt');
        $array['lengths'] = $this->session->get('lengths');
        $array['lengths_differt'] = $this->session->get('lengths_differt');

        $param_vehicules = [
            'provider' => $provider,
            'vehicules' => $this->session->get('vehicules'),
            'vehicules_differt' => $this->session->get('vehicules_differt'),
            'array' => $array
        ];
        $vehicileByProvider = $WSMaritime->getVehicileByProvider($param_vehicules);
        $this->session->set($vehicileByProvider['Resultat']['vehicules'], $vehicileByProvider['Resultat']['vehicules_differt']);
        $vehicileByProviderDiffert = $WSMaritime->getVehicileByProvider($param_vehicules, "_differt");
        $this->session->set($vehicileByProviderDiffert['Resultat']['vehicules'], $vehicileByProviderDiffert['Resultat']['vehicules_differt']);

        $params_frais = [
            'provider' => $provider,
            'session' => $array
        ];
        $fraisService = $WSMaritime->getPriceFraisService($params_frais)['Resultat'];

        $form->handleRequest($request);

        /*$pointsventes = array_map(function ($item) {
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
            'produit' => 'M',
            'montant' => 0,
        ]);

        $configAffichage = array();
        if (!is_null($WSCMS->ConfigFrontOffice()))
            $configAffichage = $WSCMS->ConfigFrontOffice()['ConfigFrontOffice'];*/

        $response = null;
        if ($request->isMethod('POST')) {

            $array['SailingID_aller'] = $sailings[0]['SailingID'];
            $array['PurchaseType'] = $request->get('PurchaseType');
            $vente = $fraisService['aller'] + $fraisService['retour'] + $timbre * ($this->session->get('type') == "aller-simple" ? 1 : 2);
            $SailingID = $sailings[0]['SailingID'];
            $vads_order_id = null;
            if (isset($sailings[1])) {
                if ($array['PurchaseType'] == "P")
                    $vente += $sailings[1]['prices']['PrvTotalToBePaid'];
                else
                    $vente += $sailings[1]['prices']['TicketTotal'];
                $array['SailingID_retour'] = $sailings[1]['SailingID'];
                $array['index_price_retour'] = $sailings[1]['prices']['Index'];
                $array['route_retour'] = $sailings[1]['RouteCode'];
                $array['date_retour'] = $sailings[1]['DepartureDate'];
                $SailingID .= '-' . $sailings[1]['SailingID'];
            }

            $array['index_price_aller'] = $sailings[0]['prices']['Index'];
            if ($array['PurchaseType'] == "P")
                $vente += $sailings[0]['prices']['PrvTotalToBePaid'];
            else
                $vente += $sailings[0]['prices']['TicketTotal'];

            $array['vente'] = $vente;
            $array['route_aller'] = $sailings[0]['RouteCode'];
            $array['date_aller'] = $sailings[0]['DepartureDate'];

            $array['prefix'] = $request->request->get('prefix');
            $array['prefix2'] = $request->request->get('prefix2');
            $array['adulte'] = $this->session->get('adulte');
            $array['enfant'] = $this->session->get('enfant');
            $array['bebe'] = $this->session->get('bebe');
            $array['chien'] = $this->session->get('chien');
            $array['chat'] = $this->session->get('chat');
            $array['session'] = $sessionID;
            $array['type'] = $this->session->get('type');

            $array['vehicules'] = $vehicules;
            $array['vehicules_differt'] = $vehicules_differt;
            $array['Motorbikes'] = $this->session->get('Motorbikes');
            $array['CountryPrefix'] = $request->request->get('country');

            $data = $form->getData();
           // dd($data);
            $data['prefix'] = $request->get('prefix');
            $data['prefix2'] = $request->get('prefix2');
            $data['payment_type'] = $request->get('payment_type');
            if ($array['type'] == 'retour-differt') {
                $array['adulte_aller'] = $adulte_aller;
                $array['enfant_aller'] = $enfant_aller;
                $array['bebe_aller'] = $bebe_aller;
                $array['adulte_retour'] = $adulte_retour;
                $array['enfant_retour'] = $enfant_retour;
                $array['bebe_retour'] = $bebe_retour;
            }
            $this->session->set('details', $sailings);
            $data['ville'] = $request->request->get('ville');
            $this->session->set('data', $data);

            $this->session->set('array', $array);

            $params = [
                'provider' => $provider,
                'data' => $data,
                'array' => $array,
                'sailings' => $sailings
            ];

            $pre_reservation = $WSMaritime->savePreReservation($params);

            if (isset($pre_reservation['save']['errorMessage']))
                $this->addFlash('danger', $pre_reservation['save']['errorMessage']);
            elseif (isset($pre_reservation['Error']))
                return $this->render('bundles/TwigBundle/Exception/error.html.twig', [
                    'title' => "Une erreur est survenue lors du traitement de votre demande",
                    'message' => $pre_reservation['Error']
                ]);

            elseif (isset($pre_reservation['save']['msgsModif'])) {
                $response = [
                    'ref' => $pre_reservation['save']['pre_reservation']['reference'],
                    'paramsModif' => $pre_reservation['save']['paramsModif'],
                ];

                $this->addFlash('warning', implode("<br>", $pre_reservation['save']['msgsModif']));

            } else {
                $id = $pre_reservation['save']['id'];
                $ref = $pre_reservation['save']['reference'];
                $amount = $pre_reservation['save']['total'];

                $ConfigurationPayement = $WSCMS->ConfigurationPayement()['ConfigurationPayement'];
                $route_confir = $this->generateUrl('confirmReservationMaritime', ['ref' => $ref], 0);
                $url_echec = $this->generateUrl('echec_sejour', [], 0);
                return $this->redirect("{$this->service->domaineBack()}/payment-electronique/2/off/M/{$ref}/{$amount}?url_succes=$route_confir&url_echec=$url_echec&configPayement={$request->get('configPayement')}");
            }

        }

        if (isset($mandatoryPax['Nationality']) and $mandatoryPax['Nationality'] != "")
            $mandatoryPax['Nationality'] = $pays[$mandatoryPax['Nationality']];

        return $this->render('FrontCommun/Maritime/details.html.twig', array(
            'provider' => $provider,
            'mandatoryPax' => $mandatoryPax,
            'fraisService' => $fraisService,
            'commission' => $details['commission'],
            'amicale' => $details['amicale'],
            'villesClient' => $details['villesClient'],
            'adulte_aller' => $adulte_aller,
            'enfant_aller' => $enfant_aller,
            'adulte_retour' => $adulte_retour,
            'enfant_retour' => $enfant_retour,
            'bebe_retour' => $bebe_retour,
            'bebe_aller' => $bebe_aller,
            'vehicules' => $vehicules,
            'vehicules_differt' => $vehicules_differt,
            'adultes' => $this->session->get('adulte'),
            'enfants' => $this->session->get('enfant'),
            'bebes' => $this->session->get('bebe'),
            'adultes_differt' => $adulte_differt,
            'enfants_differt' => $enfant_differt,
            'bebes_differt' => $bebe_differt,
            'type' => $this->session->get('type'),
            'form' => $form->createView(),
            'sailings' => $sailings,
            'condition_vente' => $details['condition_vente'],
            'response' => $response
            /*'rib' => $ModePayement['ModePayement']['CoordonnnesBancarie'],
            'rip' => $ModePayement['ModePayement']['CoordonnnesPostales'],
            'methodPayment' => $ModePayement['ModePayement']['MethodPayment'],
            'typePayment' => $ModePayement['ModePayement']['TypePayment'],
            'pointsventes' => $pointsventes,
            'configAffichage' => $configAffichage,*/
        ));
    }


    /**
     * @Route("/confirmation-reservation/{ref}", name="confirmReservationMaritime")
     */
    public function confirmationReservation($ref, Request $request, WSMaritime $WSMaritime, WSCMS $WSCMS): Response
    {
        if ($request->get('confirm')) {

            $pre_reservation = $WSMaritime->detailsPreReservation([
                'ref' => $ref
            ]);

            $resultModification = $WSMaritime->saveModification([
                'id' => $pre_reservation['Resultat']['id'],
                'paramsModifs' => $request->get('amp;paramsModifs'),
            ]);

            $ref = $resultModification['Resultat']['reference'];
            $amount = $resultModification['Resultat']['total'];

            $ConfigurationPayement = $WSCMS->ConfigurationPayement()['ConfigurationPayement'];
            $route_confir = $this->generateUrl('confirmReservationMaritime', ['ref' => $ref], 0);
            $url_echec = $this->generateUrl('echec_sejour', [], 0);
            return $this->redirect("{$this->service->domaineBack()}/payment-electronique/2/off/M/{$ref}/{$amount}?url_succes=$route_confir&url_echec=$url_echec&configPayement={$request->get('configPayement')}");
        }

        $reservation = $WSMaritime->detailsReservation([
            'ref' => $ref
        ]);

        return $this->render($this->service->checkCustomTemplate('Maritime/success.html.twig'), array(
                'success' => $reservation['Resultat']
            )
        );
    }

    /**
     * @Route("/ajax_route", name="ajaxRoute")
     */
    public function ajaxRoute(Request $request, WSMaritime $WSMaritime): Response
    {
        $route = $WSMaritime->routeAjax($_POST)['Route'];
        return new JsonResponse($route);
    }


    /**
     * @Route ("/condition-vente/{operator}/{provider}",name="condition_vente_operator")
     */
    public function conditionVenteOperator($operator, $provider, WSMaritime $WSMaritime): Response
    {
        $params = [
            'operator' => $operator,
            'provider' => $provider
        ];

        $condition_vente = $WSMaritime->ConditionVenteOperator($params)['ConditionVente'];
        if (isset($condition_vente['error']))
            return new Response($condition_vente['error']);
        else
            return $this->redirect($condition_vente['url']);
    }

    public  function getMandatoryPax($type, $cpt)
    {
        $MandatoryPaxRequired = $this->session->get('sailings')[0]['prices']['MandatoryPaxRequired'];
        $mandatoryPax = $this->session->get('mandatoryPax');
        $mandatory = array();
        for ($i = 1; $i <= $cpt; $i++) {
            if ($MandatoryPaxRequired == "true" and $mandatoryPax and $mandatoryPax['Type'] == $type and $i == 1) {
                $mandatory[$i] = ["Surname" => $mandatoryPax["Surname"],
                    "Name" => $mandatoryPax["Name"],
                    "Type" => $mandatoryPax["Type"],
                    "TicketHolder" => $mandatoryPax["TicketHolder"],
                    "Sex" => $mandatoryPax["Sex"],
                    "PMR" => $mandatoryPax["PMR"] == "true" ? ['checked' => true] : [],
                    "Nationality" => strtolower($mandatoryPax["Nationality"]),
                    "DateOfBirth" => \DateTime::createFromFormat('j/m/Y', $mandatoryPax['DateOfBirth']),
                    "LegIndicator" => $mandatoryPax["LegIndicator"],
                    "readonly" => ['readonly' => true]];
            } else {
                $mandatory[$i] = [
                    "Surname" => "",
                    "Name" => "",
                    "Type" => "",
                    "TicketHolder" => "",
                    "Sex" => "",
                    "PMR" => [],
                    "Nationality" => "",
                    "DateOfBirth" => null,
                    "LegIndicator" => "",
                    "readonly" => []
                ];
            }
        }
        return $mandatory;
    }


}