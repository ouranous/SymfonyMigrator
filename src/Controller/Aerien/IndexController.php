<?php


namespace App\Controller\Aerien;


use App\Service\Generale;
use App\Service\WSAerien;
use App\Service\WSCMS;
use App\Service\WSSejourHotel;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/aerien")
 */
class IndexController extends AbstractController
{

    public function __construct(Generale $service, WSAerien $WSAerien)
    {
        $this->service = $service;
        $this->WSAerien = $WSAerien;
    }

    /**
     * @Route("/availibility", name="availibilityVol")
     */
    public function filtreVol(Request $request, WSAerien $WSAerien): Response
    {
        $classes = $WSAerien->Classe();
        $classe = $request->get('classe');
        $dateFin = null;

        if ($request->isMethod('POST')) {
            if ($request->get('allerRetour') == 1 )
                $dateDebutFin = $request->get('date_debut');
            else
                $dateDebutFin = $request->get('date_debut_fin');

            $d = explode('-', $dateDebutFin);

            if (count($d)>1) {
                $dateDebut = trim(str_replace('/', '-', $d[0]));
                $dateFin = trim(str_replace('/', '-', $d[1]));
            }
            else
                $dateDebut = trim(str_replace('/', '-', $d[0]));

            $param = [
                'dateDebut' => date('Y-m-d',strtotime($dateDebut)),
                'dateFin' => date('Y-m-d',strtotime($dateFin)),
                'allerRetour' => $request->get('allerRetour'),
                'departDe' => $request->get('departDe'),
                'arriveeA' => $request->get('arriveeA'),
                'classe' => $classe,
                'adulte' => $request->get('adulte'),
                'bebe' => $request->get('bebe'),
                'bebesiege' => $request->get('bebesiege'),
                'enfant' => $request->get('enfant'),
                'jeune' => $request->get('jeune'),
                'senior' => $request->get('senior'),
                'directVol' => $request->get('vol_direct') == 'on' ? true : false,
                'avecBaggage' => $request->get('avec_baggages') == 'on' ? true : false,
                'remboursable' => $request->get('remboursable') == 'on' ? true : false,
                'detailsCalcul' => true,
                'detailsCalendar' => true,
                'pax' => '1',
                'marge-ponctuel-b' => null,
                'pour-marge-ponctuel-b' => false,
            ];

            $availibility = $WSAerien->AvailibilityVol($param);

            if (isset($availibility['Resultat']['errors'])){
                $errors = $availibility['Resultat']['errors'];
                $result = array_map(function ($index) use ($errors) {
                    return $errors[$index]['message'];
                }, array_keys($errors), $errors);
                $response = new Response();
                $response->setContent(json_encode([
                    'error' => implode("<br>", $result),
                ]));
                $response->headers->set('Content-Type', 'application/json');
                return $response;
            }

            $twig = $this->render($this->service->checkCustomTemplate("Aerien/availibility.html.twig"), array(
                'availibility' => $availibility,
            ))->getContent();


            $response = new Response();
            $response->setContent(json_encode([
                'twig' => $twig,
            ]));

            $response->headers->set('Content-Type', 'application/json');
            return $response;
        }

        return $this->render($this->service->checkCustomTemplate('Aerien/filtre.html.twig'), array(
            'classes' => $classes,
            'classe' => $classe
        ));
    }

    /**
     * @Route("/condition-vol/{sessionId}/{recommendationKey}/{flightKeys}/{depart}/{retour}", name="condition_vol")
     */
    public function conditionVol($sessionId, $recommendationKey, $flightKeys, $depart, $retour, WSAerien $WSAerien)
    {
        $res = [
            'sessionId' => $sessionId,
            'recommendationKey' => $recommendationKey
        ];
        foreach (explode('ostravel', $flightKeys) as $key => $item)
            $res["flightKeys"][$key] = $item;

        $result = $WSAerien->ConditionVol($res);

        $html = '<html><body><div class="row" style="background-color: #f5f5f5;">
                                  <div class="col-md-5"><h4>' . $depart . '</h4></div>
                                  <div class="col-md-2" style="top:15px;"> <i class="fa fa-arrow-right" aria-hidden="true"></i></div>
                                  <div class="col-md-5"><h4>' . $retour . '</h4></div>
                              </div><div>' . $result['Resultat'][0] . '</div> 
                       </body></html>';

        if (count($result['Resultat']) == 1) {
            return new Response($html);
        } else {
            return new Response($html . '<div class="row" style="background-color: #f5f5f5;">
                                               <div class="col-md-5"><h4>' . $retour . '</h4></div>
                                               <div class="col-md-2" style="top:15px;"><i class="fa fa-arrow-right" aria-hidden="true"></i></div>
                                               <div class="col-md-5"><h4>' . $depart . '</h4></div>
                                         </div><div>' . $result['Resultat'][1] . '</div>'
            );
        }

    }

    /**
     * @Route("/bookable_vol/{sessionId}/{recommendationKey}/{flightKeys}/{price}/{client}/{flights}/{flightsClass}", name="is_bookable")
     */
    public function confirmBookableVol($sessionId, $recommendationKey, $flightKeys, $price, $client, $flights, $flightsClass, WSAerien $WSAerien)
    {
        $res = [
            'sessionId' => $sessionId,
            'recommendationKey' => $recommendationKey
        ];

        foreach (explode('ostravel', $flightKeys) as $key => $item)
            $res["flightKeys"][$key] = $item;


        $result = $WSAerien->VolBookable($res);

        $response = new Response();
        if (isset($result['Resultat']['isBookable'])){
            if ($result['Resultat']['isBookable'])
                //return new Response(1);
           /* if ($result['Resultat']['canBeBookedOnhold'])
                $content = 1;
            else
                $content = 0;*/
            return $response->setContent(1);
        }
        else {
            if (isset($result['Resultat']['errors'])) {
                $errors = $result['Resultat']['errors'];
                $result = array_map(function ($index) use ($errors) {
                    return  $errors[$index]['message'];
                }, array_keys($errors), $errors);
                $response->setContent(json_encode([
                    'error' => implode("<br>", $result),
                ]));

                $response->headers->set('Content-Type', 'application/json');
                return $response;
            }
        }
        return $response;

    }

    /**
     * @Route("/tarifs_dispo", name="tarif_xml")
     */
    public function tarifsDispoVol( Request $request, WSAerien $WSAerien, WSCMS $WSCMS)
    {

        $price = json_decode($_POST['price'], true);

        foreach (explode('ostravel', $_POST['flightKeys']) as $key => $item)
            $flightKeys[$key] = $item;

        $flights = json_decode($_POST['flights'], true);

        $flightsClass = json_decode($_POST['flightsClass'], true);

        $date = null;
        $pays = include 'tc_pays.php';

        $phoneCountrycode = array_map(function ($p) {
            return [
                'index' => $p['ITU-T_Telephone_Code'],
                'value' => "{$p['Commo_Name']} ({$p['ITU-T_Telephone_Code']})"
            ];
        }, $pays);

        $nationality = array_map(function ($p) {
            return [
                'index' =>"{$p['ISO_3166_1_3_Letter_Code']}-{$p['ISO_3166_1_2_Letter_Code']}" ,
                'value' => $p['Commo_Name']
            ];
        }, $pays);

        $phoneCountrycodeDefault = '+216';
        $nationalityDefault = 'Tunisia';

        $form = $this->createFormBuilder()
            ->add('client', HiddenType::class, ['data' => $_POST['client']])
            ->add('sessionId', HiddenType::class, ['data' => $_POST['sessionId']])
            ->add('recommendationKey', HiddenType::class, ['data' => $_POST['recommendationKey']])
            ->add('flightKeys', HiddenType::class, ['data' => json_encode($flightKeys)])
            ->add('flights', HiddenType::class, ['data' => json_encode($flights)])
            ->add('flightsClass', HiddenType::class, ['data' => json_encode($flightsClass)])
            ->add($this->createFormBuilder()->create("customer", FormType::class, array('by_reference' => true, "label" => false))
                ->add('email', EmailType::class, ['required' => true])
                ->add('city', HiddenType::class, [
                    'required' => false,
                    'data' => 'city'
                ])
                ->add('phoneCountrycode', ChoiceType::class, [
                    'choices' => array_column($phoneCountrycode, 'index', 'value'),
                    'required' => true,
                    'data' => $phoneCountrycodeDefault
                ])
                ->add('country', ChoiceType::class, [
                    'choices' => array_column($pays, 'Commo_Name', 'Commo_Name'),
                    'data' => $nationalityDefault
                ])
                ->add('phoneNumber', TextType::class, ['required' => true])
                ->add('address', TextType::class, ['required' => true]));

        /*if ($canBeBookedOnhold)
            $form->add('onholdbooking', CheckboxType::class, array(
                'required' => false,
                'label' => 'Réserver en option ( si vous cochez cette option, la réservation sera en attente )',
                'attr' => ['class' => 'styled']
            ));
        else
            $form->add('onholdbooking', HiddenType::class, array(
                'required' => false,
                'empty_data' => false
            ));*/
        $travellers = $this->createFormBuilder()->create("travellers", FormType::class, array('by_reference' => true, "label" => false));

        $bebe = $price["bebePrice"]['number'] ? $price["bebePrice"]['number'] : 0;

        foreach (['adulte', 'child', 'senior', 'jeune', 'bebeavecsiege'] as $type)
            if ($price["{$type}Price"]['number'])
                for ($i = 1; $i <= $price["{$type}Price"]['number']; $i++) {
                    $add_infant = false;
                    if ($type == 'adulte' and $bebe > 0) {
                        $bebe -= 1;
                        $add_infant = true;
                    }
                    $travellers->add(self::formOccupations("$type-{$i}", $type, $nationality, $add_infant, $price["{$type}Price"]));
                }

        $form->add($travellers);
        $form = $form->getForm();
        $form->handleRequest($request);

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
            'produit' => 'B',
            'montant' => $price['total_vente'], //price xml
        ]);

        $configAffichage = array();
        if (!is_null($WSCMS->ConfigFrontOffice()))
            $configAffichage = $WSCMS->ConfigFrontOffice()['ConfigFrontOffice'];

        if ($form->isSubmitted() and $form->isValid()) {
            $data = $form->getData();

            foreach ($data['travellers'] as &$traveller) {
                $traveller['birthDate'] = date('Y-m-d',strtotime ($traveller['birthDate']));
                $traveller['passportExpirationDate'] = date('Y-m-d',strtotime ($traveller['passportExpirationDate']));
            }

            $data['travellers'] = array_values( $data['travellers']);

            $data['point_vente'] = $request->get('point_vente');
            $data['payment_type'] = $request->get('payment_type');

            $flights_details = json_decode($data['flights'], true);
            $data['flights'] = array_map(function ($index) use ($flights_details) {
                return [
                    'departure_date_time' => $flights_details[$index]['segments'][0]['departure']['date'] . ' ' . $flights_details[$index]['departure']['time'],
                    'departure_location' => $flights_details[$index]['departure']['locationId'],
                    'arrival_date_time' => $flights_details[$index]['arrival']['date'] . ' ' . $flights_details[$index]['arrival']['time'],
                    'arrival_location' => $flights_details[$index]['arrival']['locationId'],
                    'airlines' => $flights_details[$index]['airlines']
                ];
            }, array_keys($flights_details), $flights_details);

            $classes = json_decode($data['flightsClass'], true);

            $data['flightsClass'] = array_map(function ($item) use ($classes) {
                $class = $classes[$item];
                return array_map(function ($index) use ($class) {
                    return $class[$index]['reservationClass'];
                }, array_keys($class), $class);
            }, array_keys($classes), $classes);

            $data['totalAvanceVol'] = $request->get('total_avance_vol');

            $result = $WSAerien->SaveReservation($data);

            if ($result['Resultat']['montantPayementElectronique'] > 0) {
                $ConfigurationPayement = $WSCMS->ConfigurationPayement()['ConfigurationPayement'];
                $route_confir = $this->generateUrl('confirmReservation', ['id' => $result['Resultat']['id']], 0);
                $url_echec = $this->generateUrl('echec_sejour', [], 0);
                return $this->redirect("{$this->service->domaineBack()}/payment-electronique/2/{$result['Resultat']['id']}/B?url_succes=$route_confir&url_echec=$url_echec&configPayement={$request->get('configPayement')}");
            }

            /*$response = new Response();
            if (isset($result['Resultat']['error'])) {

                $response->setContent(json_encode([
                    'error' => $result['Resultat']['error'],
                ]));
                return $response;
               //$this->addFlash('danger', implode("<br>", $result['Resultat']['error']));

            }
            else
                return $response->setContent(json_encode([
                    'id' => $result['Resultat']['id'],
                ]));*/
            return $this->redirectToRoute('confirmReservation', ['id' => $result['Resultat']['id']]);


        }
        return $this->render($this->service->checkCustomTemplate('Aerien/tarif-dispo.html.twig'), [
            'form' => $form->createView(),
            'client' => $_POST['client'],
            'price' => $price,
            'sessionId' => $_POST['sessionId'],
            'recommendationKey' => $_POST['recommendationKey'],
            'flightKeys' => $_POST['flightKeys'],
            'flights' => $flights,
            'flightsClass' => $flightsClass,
            'rib' => $ModePayement['ModePayement']['CoordonnnesBancarie'],
            'rip' => $ModePayement['ModePayement']['CoordonnnesPostales'],
            'methodPayment' => $ModePayement['ModePayement']['MethodPayment'],
            'typePayment' => $ModePayement['ModePayement']['TypePayment'],
            'pointsventes' => $pointsventes,
            'configAffichage' => $configAffichage
        ]);
    }

    function formOccupations($index, $type, $nationality, $add_infant = false, $price)
    {
        $nationalityDefault = 'TUN-TN';

        $code_type = [
            'adulte' => 'ADT',
            'child' => 'CHD',
            'bebe' => 'INF',
            'senior' => 'SNR',
            'jeune' => 'YTH',
            'bebeavecsiege' => 'INS'
        ];

        $form = $this->createFormBuilder()->create($index, FormType::class, array('label' => false, 'by_reference' => true))
            ->add('type', HiddenType::class, ['data' => $code_type[$type]])
            ->add('specialService', HiddenType::class, ['data' => "BBML"])
            ->add('sex', ChoiceType::class, array(
                'choices' => array(
                    'Femme' => 'F',
                    'Homme' => 'M'
                )))
            ->add('firstname')
            ->add('lastname', TextType::class)
            ->add('birthDate', TextType::class, array(
                'attr' => array(
                    'data-mask' => '99-99-9999'
                ),
                'required' => true,
            ))
            ->add('nationality', ChoiceType::class, array(
                'choices' => array_column($nationality, 'index', 'value'),
                'data' => $nationalityDefault

            ))
            ->add('passportNumber', TextType::class, ['required' => true])
            ->add('passportExpirationDate', TextType::class, array(
                'attr' => array(
                    'data-mask' => '99-99-9999'
                ),
                'required' => true,

            ))
            ->add('price_vente', HiddenType::class, ['data' => $price['total_vente'] / $price['number']])
            ->add('price_achat', HiddenType::class, ['data' => $price['total_achat'] / $price['number']]);

        if ($add_infant) {
            $infant = $this->createFormBuilder()->create('infant', FormType::class, array('label' => false, 'by_reference' => true))
                ->add('sex', 'choice', array(
                    'choices' => array(
                        'F' => 'Femme',
                        'H' => 'Homme'
                    )))
                ->add('firstname', TextType::class, ['required' => true])
                ->add('lastname', TextType::class, ['required' => true])
                ->add('birthDate', TextType::class, array(
                    'attr' => array(
                        'data-mask' => '99-99-9999'
                    ),
                    'required' => true
                ))
                ->add('nationality', ChoiceType::class, array(
                    'choices' => array_column($nationality, 'value', 'index'),
                    'data' => $nationalityDefault
                ))
                ->add('passportNumber', TextType::class, ['required' => true])
                ->add('passportExpirationDate', TextType::class, array(
                    'attr' => array(
                        'data-mask' => '99-99-9999'
                    ),
                    'required' => true
                ))
                ->add('price_vente', HiddenType::class, ['data' => $price['total_vente'] / $price['number']])
                ->add('price_achat', HiddenType::class, ['data' => $price['total_achat'] / $price['number']]);
            $form->add($infant);
        }
        return $form;
    }


    /**
     * @Route("/confirmation-reservation/{id}", name="confirmReservation")
     */
    public function success($id, WSAerien $WSAerien, Request $request)
    {
        $reservation = $WSAerien->DetailsReservation(['id' => $id]);

        return $this->render($this->service->checkCustomTemplate("Aerien/success.html.twig"), [
            'success' => $reservation
            ]);
    }
}