<?php


namespace App\Controller\Aerien;


use App\Service\Generale;
use App\Service\WSAerien;
use App\Service\WSCMS;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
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
     * @Route("/airport-typeahead",name="airport_typeahead")
     */
    public function sourceTypeaheadAirport(WSAerien $WSAerien, Request $request)
    {
        $listAirports = $WSAerien->ListAirportsTypeahead([
            'query' => $_GET['query'],
            'length' => $_GET['length']
        ]);
        return new JsonResponse($listAirports['Resultat']);
    }

    /**
     * @Route("/condition-vol", name="condition_vol")
     */
    public function conditionVol(Request $request, WSAerien $WSAerien)
    {
        $flightKeys = $request->get('flightKeys');
        $depart = $request->get('depart');
        $retour = $request->get('retour');

        foreach (explode('ostravel', $flightKeys) as $key => $item)
            $res["flightKeys"][$key] = $item;

        $res['token'] = json_decode($request->get('token'), true);
        $res['flights'] = json_decode($request->get('flights'), true);
        $res['price'] = json_decode($request->get('price'), true);
        $res['provider'] = $request->get('provider');

        $result = $WSAerien->ConditionVol($res);

        if (isset($result['Resultat']['errors'])) {
            $result = array_map(function ($index, $value) {
                return $value['message'];
            }, array_keys($result['Resultat']['errors']), $result['Resultat']['errors']);

            return new JsonResponse([
                'error' => implode("<br>", $result),
            ]);
        }
        else
            return new JsonResponse($result['Resultat']);
    }

    /**
     * @Route("/bookable_vol", name="is_bookable")
     */
    public function confirmBookableVol( WSAerien $WSAerien)
    {

        foreach (explode('ostravel', $_POST['flightKeys']) as $key => $item)
            $res["flightKeys"][$key] = $item;

        $price = json_decode($_POST['price'], true);
        $flights = json_decode($_POST['flights'], true);

        $res['token'] = json_decode($_POST['token'], true);
        $res['provider'] = $_POST['provider'];

        $result = $WSAerien->VolBookable($res);

        $response = new Response();
        if (isset($result['Resultat']['isBookable'])){
            if ($result['Resultat']['isBookable']) {
                if (isset($_POST['serviceFlightDetail']) and $_POST['serviceFlightDetail'] == 'true' and $_POST['flightDetail'] == 'false') {
                    $param = [
                        'price' => $price,
                        'token' => $res['token'],
                        'flights' => $flights,
                        'provider' => $_POST['provider']
                    ];

                    $result_flight = $WSAerien->ConditionVol($param)['Resultat'];

                    if (isset($result_flight['errors'])) {
                        $errors = $result_flight['errors'];
                        $result_flight = array_map(function ($index) use ($errors) {
                            return $errors[$index]['message'];
                        }, array_keys($errors), $errors);
                        $response->setContent(json_encode([
                            'error' => implode("<br>", $result_flight),
                        ]));
                    } else {
                        $params = [
                            'bookable' => 1,
                            'token' => $result_flight['token'],
                            'price' => $result_flight['price'],
                            'flights' => $result_flight['flights']
                        ];
                        $response->setContent(json_encode($params));
                    }
                }
                else
                    $response->setContent(json_encode(['bookable' => 1]));
            }
            else
                $response->setContent(json_encode([
                    'error' => "Désolé, la réservation n'est pas bookable",
                ]));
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

               /* $response->headers->set('Content-Type', 'application/json');
                return $response;*/
            }
        }
        $response->headers->set('Content-Type', 'application/json');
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

        $token = json_decode($_POST['token'], true);

        $proprietaire = $_POST['proprietaire'];
        //$flightsClass = json_decode($_POST['flightsClass'], true);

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

        $agence = $WSCMS->Agence()['Agence'];

        foreach ($pays as $key => $p) {
            if ($p['ISO_3166_1_2_Letter_Code'] == strtoupper($agence['nationalite'])) {
                $nationalityDefaultName = $p['Commo_Name'];
                $nationalityDefaultIndex = "{$p['ISO_3166_1_3_Letter_Code']}-{$p['ISO_3166_1_2_Letter_Code']}";
                $nationalityDefaultCode2 = $p['ISO_3166_1_2_Letter_Code'];
            }
        }

        $phoneCountrycodeDefault = $agence['prefixTel'];
        /*$phoneCountrycodeDefault = '+213';
        $nationalityDefault = 'Algeria';*/

        $form = $this->createFormBuilder()
//            ->add('client', HiddenType::class, ['data' => $_POST['client']])
            ->add('token', HiddenType::class, ['data' => $_POST['token']])
            ->add('provider', HiddenType::class, ['data' => $_POST['provider']])
            ->add('proprietaire', HiddenType::class, ['data' => $_POST['proprietaire']])
            ->add('typeVol', HiddenType::class, ['data' => $_POST['typeVol']])
            ->add('flightKeys', HiddenType::class, ['data' => json_encode($flightKeys)])
            ->add('flights', HiddenType::class, ['data' => json_encode($flights)]);

        $customer = $this->createFormBuilder()->create("customer", FormType::class, array('by_reference' => true, "label" => false))
            ->add('sexe', ChoiceType::class, array(
                'choices' => array(
                    'Femme' => '2',
                    'Homme' => '1'
                )))
            ->add('nom', TextType::class, ['required' => true])
            ->add('prenom', TextType::class, ['required' => true])
            ->add('email', EmailType::class, ['required' => true])
            ->add('city', TextType::class, ['required' => $proprietaire == 'CyberesaBilletterie' ? true : false,])
            ->add('phoneCountrycode', ChoiceType::class, [
                'choices' => array_flip(array_column($phoneCountrycode, 'value', 'index')),
                'required' => true,
                'data' => $phoneCountrycodeDefault
            ])
            ->add('country', ChoiceType::class, [
                'choices' => array_flip(array_column($pays, 'Commo_Name', $proprietaire == 'CyberesaBilletterie' ? 'ISO_3166_1_2_Letter_Code' : 'Commo_Name')),
                'data' => $proprietaire == 'CyberesaBilletterie' ? $nationalityDefaultCode2 : $nationalityDefaultName
            ])
            ->add('phoneNumber', TextType::class, ['required' => true])
            ->add('address', TextType::class, ['required' => true]);

        if ($proprietaire == 'CyberesaBilletterie')
            $customer->add('codePostal', TextType::class, ['required' => true]);

        $form->add($customer);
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

        if ($proprietaire == 'Algebratec')
            $types_passager = ['adulte', 'child', 'senior', 'jeune', 'bebeavecsiege'];
        else
            $types_passager = ['adulte', 'child', 'bebe'];

        $bebe = $price["bebePrice"] ? $price["bebePrice"]['number'] : 0;

        foreach ($types_passager as $type)
            if ($price["{$type}Price"]) {
                $first_adult = false;
                for ($i = 1; $i <= $price["{$type}Price"]['number']; $i++) {
                    $add_infant = false;
                    if ($proprietaire == 'Algebratec')
                        if ($type == 'adulte' and $bebe > 0) {
                            $bebe -= 1;
                            $add_infant = true;
                        }
                    $travellers->add(self::formOccupations("$type-{$i}", $type, $nationality, $add_infant, $price["{$type}Price"], $nationalityDefaultIndex, $first_adult, $phoneCountrycode, $phoneCountrycodeDefault, isset($token['passengers']) ? $token['passengers'] : null));
                    if ($type == 'adulte') {
                        if (!$first_adult) {
                            $first_adult = true;
                        }
                    }
                }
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
        }, $WSCMS->PointVente(['franchis' => true])['PointsVente']);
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
            $classes = [];
            $data['flights'] = array_map(function ($index) use ($flights_details, &$classes) {
                $airlines = array_map(function($index, $value) {
                    return $value['airlines'];
                }, array_keys($flights_details[$index]['segments']), $flights_details[$index]['segments']);

                $classes[] = array_map(function($index, $value) {
                    return $value['reservationClass'];
                }, array_keys($flights_details[$index]['segments']), $flights_details[$index]['segments']);

                return [
                    'departure_date_time' => reset($flights_details[$index]['segments'])['departure']['date'] . ' ' . $flights_details[$index]['departure']['time'],
                    'departure_location' => $flights_details[$index]['departure']['locationId'],
                    'departure_airoport_name' => $flights_details[$index]['departure']['airoport_name'],
                    'arrival_date_time' => $flights_details[$index]['arrival']['date'] . ' ' . $flights_details[$index]['arrival']['time'],
                    'arrival_location' => $flights_details[$index]['arrival']['locationId'],
                    'arrival_airoport_name' => $flights_details[$index]['arrival']['airoport_name'],
                   // 'airlines' => $flights_details[$index]['airlines'],
                    'airlines' => $airlines,
                    'bagage' => $flights_details[$index]['bagage'],
                ];
            }, array_keys($flights_details), $flights_details);

            $data['flightsClass'] = $classes;
            $data['totalAvanceVol'] = $request->get('total_avance_vol');
            $data['price_marge_web_B2B'] = $price['marge_web_B2B'];
            $data['token'] = json_decode($data['token'], true);

            $uniqid = sha1(uniqid(mt_rand(), TRUE));
            if ($request->files->get('fichier') != null)
                foreach ($request->files->get('fichier') as $i => $file)
                    $data['file-passeport'][] = [
                        'nom' => "$i-$uniqid.{$file->guessExtension()}",
                        'ordre' => 0,
                        'base64' => [
                            'contents' => base64_encode(file_get_contents($file->getPathName())),
                            'originalName' => $file->getClientOriginalName(),
                            'size' => $file->getSize(),
                            'mimeType' => $file->getMimeType()
                        ],
                        'nomOrigine' => $file->getClientOriginalName(),
                        'taille' => '',
                        'width' => getimagesize($file)[0],
                        'height' => getimagesize($file)[1]
                    ];

            $result = $WSAerien->SaveReservation($data);

            if (isset($result['Resultat']['error']))
                return $this->render('bundles/TwigBundle/Exception/error.html.twig', [
                    'title' => "Une erreur est survenue lors du traitement de votre demande",
                    'message' => $result['Resultat']['error']
                ]);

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
            'price' => $price,
            'token' => $_POST['token'],
            'proprietaire' => $proprietaire,
            //            'client' => $_POST['client'],
            'flightKeys' => $_POST['flightKeys'],
            'flights' => $flights,
            'rib' => $ModePayement['ModePayement']['CoordonnnesBancarie'],
            'rip' => $ModePayement['ModePayement']['CoordonnnesPostales'],
            'methodPayment' => $ModePayement['ModePayement']['MethodPayment'],
            'typePayment' => $ModePayement['ModePayement']['TypePayment'],
            'pointsventes' => $pointsventes,
            'configAffichage' => $configAffichage,
            'typeVol' => $_POST['typeVol'],
            'provider' => $_POST['provider'],
            'departALG' => isset($_POST['departALG']) ? $_POST['departALG'] : null
        ]);
    }

    function formOccupations($index, $type, $nationality, $add_infant = false, $price, $nationalityDefault, $first_adult, $phoneCountrycode, $phoneCountrycodeDefault, $passagers)
    {
        //$nationalityDefault = 'DZA-DZ';

        if ($passagers) {
            foreach ($passagers as $key => $passager) {
                unset($passagers[$key]);
                $passagers[$passager['Name']] = $passager;
            }
        }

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
            ->add('firstname', TextType::class)
            ->add('lastname', TextType::class)
            ->add('birthDate', TextType::class, array(
                'attr' => array(
                    'data-mask' => '99-99-9999'
                ),
                'required' => true,
            ))
            ->add('nationality', ChoiceType::class, array(
                'choices' => array_flip(array_column($nationality, 'value', 'index')),
                'data' => $nationalityDefault,
                'attr' => [
                    'data-live-search' => 'true'
                ]
            ))
            ->add('passportNumber', TextType::class, ['required' => isset($passagers['PassportNumber']) ? filter_var($passagers['PassportNumber']['Required'], FILTER_VALIDATE_BOOLEAN) : true])
            ->add('passportExpirationDate', TextType::class, array(
                'attr' => array(
                    'data-mask' => '99-99-9999'
                ),
                'required' => isset($passagers['PassportExpiryDate']) ? filter_var($passagers['PassportExpiryDate']['Required'], FILTER_VALIDATE_BOOLEAN) : true,

            ))
            ->add('price_vente', HiddenType::class, ['data' => $price['total_vente'] / $price['number']])
            ->add('price_achat', HiddenType::class, ['data' => $price['total_achat'] / $price['number']]);

        if ($passagers) {
            if ($type == 'adulte' and !$first_adult) {
                $form->add('prefixTel', ChoiceType::class, [
                    'choices' => array_flip(array_column($phoneCountrycode, 'value', 'index')),
                    'required' => filter_var($passagers['PassengerTelephone']['Required'], FILTER_VALIDATE_BOOLEAN),
                    'data' => $phoneCountrycodeDefault
                ]);
                $form->add('tel', TextType::class, ['required' => filter_var($passagers['PassengerTelephone']['Required'], FILTER_VALIDATE_BOOLEAN)]);
                $form->add('email', EmailType::class, ['required' => filter_var($passagers['PassengerEmail']['Required'], FILTER_VALIDATE_BOOLEAN)]);
                $form->add('FrequentFlyerNumber', TextType::class, ['required' => filter_var($passagers['FrequentFlyerNumber']['Required'], FILTER_VALIDATE_BOOLEAN)]);
                $form->add('idCarteNationale', TextType::class, ['required' => filter_var($passagers['NationalIDCard']['Required'], FILTER_VALIDATE_BOOLEAN)]);
            }
        }

        if ($add_infant) {
            $infant = $this->createFormBuilder()->create('infant', FormType::class, array('label' => false, 'by_reference' => true))
                ->add('sex', ChoiceType::class, array(
                    'choices' => array(
                        'Femme' => 'F',
                        'Homme' => 'H'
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
                    'choices' => array_flip(array_column($nationality, 'value', 'index')),
                    'data' => $nationalityDefault,
                    'attr' => [
                        'data-live-search' => 'true'
                    ]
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


    /**
     * @Route("/vol-search", name="volSearch")
     */
    public function searchVol(Request $request, WSAerien $WSAerien)
    {

        try {
            $classes['Resultat'] = [
                [
                    'id' => 'Y',
                    'typeClasse' => 'Economy'
                ],
                [
                    'id' => 'W',
                    'typeClasse' => 'Premium Economy'
                ],
                [
                    'id' => 'C',
                    'typeClasse' => 'Business'
                ],
                [
                    'id' => 'F',
                    'typeClasse' => 'First'
                ]
            ];

            if ($request->isMethod('POST')) {

                $class = $request->get('classe');

                $months = ['01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr', '05' => 'May', '06' => 'Jun', '07' => 'Jul', '08' => 'Aug', '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dec'];

                $bagage = $request->get('avec_baggages')? 'true' : 'false';
                $direct = $request->get('vol_direct') ? 'true' : 'false';
                $remboursable = $request->get('remboursable') ? 'true' : 'false';

                $params = [
                    'direct' => "&direct=$direct",
                    'ref' => "&ref=$remboursable",
                    'langCode' => '&langCode=FR',
                    'baggage' => "&baggage=$bagage",
                ];

                $params['passagers'] = '&adult=' . $request->get('adulte') . '&child=' . $request->get('enfant') . '&infant=' . $request->get('bebe');

                if ($request->get('allerRetour') == 1) {
                    $date_debut = explode('/', $request->get('date_debut'));
                    $date_debut[1] = $months[$date_debut[1]];
                    $date_debut = implode('-', $date_debut);

                    $params['key'] = '&key=OW';
                    $params['triptype'] = '&triptype=1';

                    $params['destinations'] = 'dep1=' . $request->get('codeDepartDe') . '&ret1=' . $request->get('codeArriveeA') . '&dtt1=' . $date_debut . '&cl1=' . $class;

                } elseif ($request->get('allerRetour') == 2) {
                    $debut_fin = explode(' - ', $request->get('date_debut_fin'));

                    $date_debut = explode('/', $debut_fin[0]);
                    $date_debut[1] = $months[$date_debut[1]];
                    $date_debut = implode('-', $date_debut);

                    $date_fin = explode('/', $debut_fin[1]);
                    $date_fin[1] = $months[$date_fin[1]];
                    $date_fin = implode('-', $date_fin);


                    $params['destinations'] = 'dep1=' . $request->get('codeDepartDe') . '&ret1=' . $request->get('codeArriveeA') . '&dtt1=' . $date_debut . '&cl1=' . $class . '&dep2=' . $request->get('codeArriveeA') . '&ret2=' . $request->get('codeDepartDe') . '&dtt2=' . $date_fin . '&cl2=' . $class;

                    $params['key'] = '&key=IRT';
                    $params['triptype'] = '&triptype=2';
                } else/*if ($request->get('allerRetour') == 3)*/ {

                    $destinations = $request->get('multi');
                    $destinations = $destinations['destinations'];

                    $params['destinations'] = array_map(function ($index) use ($destinations, $class, $months) {
                        $date = explode('/', $destinations[$index]['dateDepart']);
                        $date[1] = $months[$date[1]];
                        $date = implode('-', $date);

                        $i = $index + 1;
                        $destinations_string = "dep$i=" . $destinations[$index]['codeDepartDe'] . "&ret$i=" . $destinations[$index]['codeArriveeA'] . "&dtt$i=" . $date . "&cl$i=" . $class;

                        $length_destinations = count($destinations);
                        $destinations_vides = "";
                        if ($length_destinations <= 3) {
                            for ($j = $length_destinations + 1; $j <= 3; $j++) {
                                $destinations_vides .= "&dep$j=&ret$j=&dtt$j=&cl$j=";
                            }
                        }
                        if ($length_destinations >= 4 and $length_destinations <= 6) {
                            for ($j = $length_destinations + 1; $j <= 6; $j++) {
                                $destinations_vides .= "&dep$j=&ret$j=&dtt$j=&cl$j=";
                            }
                        }


                        if ($index === count($destinations) - 1) {
                            return $destinations_string .= $destinations_vides;
                        }

                        return $destinations_string;


                    }, array_keys($destinations), $destinations);


                    $params['destinations'] = implode('&', $params['destinations']);

                    if (count($destinations) > 3) {
                        $params['key'] = '&key=NMC';
                        $params['triptype'] = '&triptype=3';
                    } else {
                        $params['key'] = '&key=MC';
                        $params['triptype'] = '&triptype=1';
                    }
                }

                $path = "https://tunivision.amadeusonlinesuite.com/Flight/search?" . $params['destinations'] . $params['triptype'] . $params['passagers'] . $params['direct'] . $params['key'] . $params['langCode'] . '&airlines=' . $params['ref'] . '&curr=' . $params['baggage'];

                return $this->redirect($path);

            }
        } catch (\Exception $exception) {
            $this->addFlash('danger', $exception->getMessage() . " - File: " . $exception->getFile() . " - Line: " . $exception->getLine());
        }

        return $this->render($this->service->checkCustomTemplate('Aerien/filtre.html.twig'), array(
            'classes' => $classes,
            'classe' => $request->get('classe'),
            'params' => null,
            'show' => false
        ));
    }

    /**
     * @Route("/{departDe}/{arriveeA}/{allerRetour}/{date_debut}/{adulte}/{enfant}/{bebe}/{bebesiege}/{jeune}/{senior}/{classe}/{vol_direct}/{avec_baggages}/{remboursable}/{date_debut_fin}",
     *     name="availibilityVol",
     *     defaults={"departDe":"all", "arriveeA":"all", "allerRetour":2, "date_debut":"now", "adulte":"1", "enfant":"0", "bebe":"0", "bebesiege":"0", "jeune":"0", "senior":"0", "classe":1, "vol_direct":false, "avec_baggages":false, "remboursable":false, "date_debut_fin":"all"})
     */
    public function filtreVol($departDe, $arriveeA, $allerRetour, $date_debut, $adulte, $enfant, $bebe, $bebesiege, $jeune, $senior, $classe, $vol_direct, $avec_baggages, $remboursable, $date_debut_fin,  Request $request, WSAerien $WSAerien, WSCMS $WSCMS): Response
    {
        $classes = $WSAerien->Classe();
        $class = $request->get('classe');

        $aeroports = $WSAerien->Aeroports()['Resultat'];

        $search_recommended_departure = explode('###', $WSCMS->ConfigFrontOffice()['ConfigFrontOffice']['VOL']['SEARCH_DEPARTURE_RECOMMENDED']);
        $search_recommended_arrival = explode('###', $WSCMS->ConfigFrontOffice()['ConfigFrontOffice']['VOL']['SEARCH_ARRIVAL_RECOMMENDED']);

        $search_recommended_departure = (count($search_recommended_departure) > 1 ? $search_recommended_departure[1] : $search_recommended_departure[0]);
        $search_recommended_arrival = (count($search_recommended_arrival) > 1 ? $search_recommended_arrival[1] : $search_recommended_arrival[0]);


        if ($departDe == "all") {
            if (($key = array_search($search_recommended_departure, array_column($aeroports, 'name'))) !== false)
                $departDe = $aeroports[$key]['id'] . '#' . $search_recommended_departure;
            else
                $this->addFlash('danger', 'Veuillez choisir un aéroport de départ');
        }

        if ($arriveeA == "all") {
            if (($key = array_search($search_recommended_arrival, array_column($aeroports, 'name'))) !== false)
                $arriveeA = $aeroports[$key]['id'] . '#' . $search_recommended_arrival;
            else
                $this->addFlash('danger', "Veuillez choisir un aéroport d'arrivée");
        }

        if ($date_debut == 'now')
            $date_debut = (new \DateTime('now'))->format('Y-m-d');

        if ($date_debut_fin == 'all') {
            $debut = (new \DateTime('now'))->format('Y-m-d');
            $fin = (new \DateTime('now'))->modify('+1 day')->format('Y-m-d');
            $date_debut_fin = $debut . ' - ' . $fin;
        }

        $bounds = [];
        if ($allerRetour == 1) {
            if (strpos($departDe, '#') === false)
                $departDe = preg_replace('/-/', '#', $departDe, 1);

            if (strpos($arriveeA, '#') === false)
                $arriveeA = preg_replace('/-/', '#', $arriveeA, 1);

           /* $departDe = trim(preg_replace('/-/', '#', $departDe, 1));
            $arriveeA = trim(preg_replace('/-/', '#', $arriveeA, 1));*/
            $date_debut_fin = null;
        }

        elseif ($allerRetour == 2) {
            $d = explode(' - ', $date_debut_fin);

            if (count($d) > 1) {
                $date_debut = $d[0];
                $date_debut_fin = $d[1];
            } else
                $date_debut = $d[0];

            if (strpos($departDe, '#') === false)
                $departDe = preg_replace('/-/', '#', $departDe, 1);

            if (strpos($arriveeA, '#') === false)
                $arriveeA = preg_replace('/-/', '#', $arriveeA, 1);

           // $departDe = trim(preg_replace('/-/', '#', $departDe, 1));
           // $arriveeA = trim(preg_replace('/-/', '#', $arriveeA, 1));

        }
        else {
            $date_debut_fin = null;
            $date_debut = null;
            $departDe = explode(',', $request->get('departDe'));
            $arriveeA = explode(',', $request->get('arriveeA'));

           /* $departDe = explode(',', trim(preg_replace('/-/', '#', $request->get('departDe'))));
            $arriveeA = explode(',', trim(preg_replace('/-/', '#', $request->get('arriveeA'))));*/
            $date = explode(',', $request->get('date_debut'));


            for ($i = 0; $i < count($departDe); $i++) {
                if (strpos($departDe[$i], '#') === false)
                    $departDe[$i] = preg_replace('/-/', '#', $departDe[$i], 1);

                if (strpos($arriveeA[$i], '#') === false)
                    $arriveeA[$i] = preg_replace('/-/', '#', $arriveeA[$i], 1);

                $destinations[$i] = [
                    'departDe' => $departDe[$i],
                    'arriveeA' => $arriveeA[$i],
                    'date' => $date[$i],
                ];
            }

            $bounds = array_map(function($index) use ($destinations) {
                return [
                    'departureDate' => (new \DateTime(trim(str_replace('/', '-', $destinations[$index]['date']))))->format('Y-m-d'),
                    'destination' => $destinations[$index]['arriveeA'],
                    'origin' => $destinations[$index]['departDe']
                ];
            }, array_keys($destinations), $destinations);

            /*  $destinations = $_POST['multi']['destinations'];

              $bounds = array_map(function($index) use($destinations) {
                  return [
                      'departureDate' => (new \DateTime(trim(str_replace('/', '-', $destinations[$index]['dateDepart']))))->format('Y-m-d'),
                      'destination' => $destinations[$index]['arriveeA'],
                      'origin' => $destinations[$index]['departDe']
                  ];
              }, array_keys($destinations), $destinations);*/
            // dd($destinations, $bounds);
        }

        $params = [
            'dateDebut' => $date_debut ? (new \DateTime($date_debut))->format('Y-m-d') : null,
            'dateFin' => $date_debut_fin ? (new \DateTime($date_debut_fin))->format('Y-m-d') : null,
            'allerRetour' => intval($allerRetour),
            'departDe' => $departDe,
            'arriveeA' => $arriveeA,
            'classe' => intval($classe),
            'adulte' => $adulte,
            'bebe' => $bebe,
            'bebesiege' => $bebesiege,
            'enfant' => $enfant,
            'jeune' => $jeune,
            'senior' => $senior,
            'directVol' => filter_var($vol_direct, FILTER_VALIDATE_BOOLEAN),
            'avecBaggage' => filter_var($avec_baggages, FILTER_VALIDATE_BOOLEAN),
            'remboursable' => filter_var($remboursable, FILTER_VALIDATE_BOOLEAN),
            'detailsCalcul' => true,
            'detailsCalendar' => true,
            'pax' => '1',
            'marge-ponctuel-b' => null,
            'pour-marge-ponctuel-b' => false,
            'bounds' => $bounds ? $bounds : null
        ];

        $availibility = $WSAerien->AvailibilityVol($params);

        if ($request->isXmlHttpRequest()) {
            $response = new Response();
            if (isset($availibility['Resultat']['errors']) and empty($availibility['Resultat']['recommendations'])) {
                $response->setContent(json_encode([
                    'error' => "Désolé, pas de résultat trouvé !",
                ]));

                $response->headers->set('Content-Type', 'application/json');
                return $response;

            } else {
                $response->setContent(json_encode([
                    //  'twig' => $twig,
                    'params' => $params,
                    'availibility' => $availibility
                ]));

                $response->headers->set('Content-Type', 'application/json');

                return $response;
            }
        }

        return $this->render($this->service->checkCustomTemplate('Aerien/filtre.html.twig'), array(
            'classes' => $classes,
            'classe' => $class,
            'availibility' => $availibility,
            'params' => $params,
            'show' => true // afficher des elts spécifique pour Rt avec xml
        ));
    }
}