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
        $sessionId = $request->get('sessionId');
        $recommendationKey = $request->get('recommendationKey');
        $flightKeys = $request->get('flightKeys');
        $depart = $request->get('depart');
        $retour = $request->get('retour');

        $res = [
            'sessionId' => $sessionId,
            'recommendationKey' => $recommendationKey
        ];
        foreach (explode('ostravel', $flightKeys) as $key => $item)
            $res["flightKeys"][$key] = $item;

        $result = $WSAerien->ConditionVol($res);

        if (strpos($depart, ',') and strpos($retour, ',')) {
            $depart = explode(',', $depart);
            $retour = explode(',', $retour);
        }

        if (!is_array($depart) and !is_array($retour)) {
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
        } else {
            $result = $result['Resultat'];
            $html = array_map(function ($index) use ($result, $depart, $retour) {

                return '<html><body><div class="row" style="background-color: #f5f5f5;">
                                  <div class="col-md-5"><h4>' . $depart[$index] . '</h4></div>
                                  <div class="col-md-2" style="top:15px;"> <i class="fa fa-arrow-right" aria-hidden="true"></i></div>
                                  <div class="col-md-5"><h4>' . $retour[$index] . '</h4></div>
                              </div><div>' . $result[$index] . '</div> 
                       </body></html>';
            }, array_keys($result), $result);

            return new Response(implode(' ', $html));
        }

    }

    /**
     * @Route("/bookable_vol", name="is_bookable")
     */
    public function confirmBookableVol( WSAerien $WSAerien)
    {

        $res = [
            'sessionId' => $_POST['sessionId'],
            'recommendationKey' => $_POST['recommendationKey']
        ];

        foreach (explode('ostravel', $_POST['flightKeys']) as $key => $item)
            $res["flightKeys"][$key] = $item;


        $flights = $_POST['flights'];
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

        $phoneCountrycodeDefault = '+213';
        $nationalityDefault = 'Algeria';

        $form = $this->createFormBuilder()
            ->add('client', HiddenType::class, ['data' => $_POST['client']])
            ->add('sessionId', HiddenType::class, ['data' => $_POST['sessionId']])
            ->add('typeVol', HiddenType::class, ['data' => $_POST['typeVol']])
            ->add('recommendationKey', HiddenType::class, ['data' => $_POST['recommendationKey']])
            ->add('flightKeys', HiddenType::class, ['data' => json_encode($flightKeys)])
            ->add('flights', HiddenType::class, ['data' => json_encode($flights)])
            ->add('flightsClass', HiddenType::class, ['data' => json_encode($flightsClass)])
            ->add($this->createFormBuilder()->create("customer", FormType::class, array('by_reference' => true, "label" => false))
                ->add('nomPrenom', TextType::class)
                ->add('email', EmailType::class, ['required' => true])
                ->add('city', HiddenType::class, [
                    'required' => false,
                    'data' => 'city'
                ])
                ->add('phoneCountrycode', ChoiceType::class, [
                    'choices' => array_column($phoneCountrycode, 'index', 'value'),
                    'required' => true,
                    'data' => $phoneCountrycodeDefault,
                    'attr' => [
                        'data-live-search' => 'true'
                    ]
                ])
                ->add('country', ChoiceType::class, [
                    'choices' => array_column($pays, 'Commo_Name', 'Commo_Name'),
                    'data' => $nationalityDefault,
                    'attr' => [
                        'data-live-search' => 'true'
                    ]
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

        $bebe = $price["bebePrice"] ? $price["bebePrice"]['number'] : 0;

        foreach (['adulte', 'child', 'senior', 'jeune', 'bebeavecsiege'] as $type)
            if ($price["{$type}Price"])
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
                    'departure_airoport_name' => $flights_details[$index]['departure']['airoport_name'],
                    'arrival_date_time' => $flights_details[$index]['arrival']['date'] . ' ' . $flights_details[$index]['arrival']['time'],
                    'arrival_location' => $flights_details[$index]['arrival']['locationId'],
                    'arrival_airoport_name' => $flights_details[$index]['arrival']['airoport_name'],
                    'airlines' => $flights_details[$index]['airlines'],
                    'bagage' => $flights_details[$index]['bagage'],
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

            $data['price_marge_web_B2B'] = $price['marge_web_B2B'];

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
            'configAffichage' => $configAffichage,
            'typeVol' => $_POST['typeVol'],
            'departALG' => $_POST['departALG']
        ]);
    }

    function formOccupations($index, $type, $nationality, $add_infant = false, $price)
    {
        $nationalityDefault = 'DZA-DZ';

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
                'required' => true,

            ))
            ->add('price_vente', HiddenType::class, ['data' => $price['total_vente'] / $price['number']])
            ->add('price_achat', HiddenType::class, ['data' => $price['total_achat'] / $price['number']]);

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
                    'choices' => array_column($nationality, 'value', 'index'),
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
            $departDe = trim(preg_replace('/-/', '#', $departDe, 1));
            $arriveeA = trim(preg_replace('/-/', '#', $arriveeA, 1));
            $date_debut_fin = null;
        }

        elseif ($allerRetour == 2) {
            $d = explode(' - ', $date_debut_fin);

            if (count($d) > 1) {
                $date_debut = $d[0];
                $date_debut_fin = $d[1];
            } else
                $date_debut = $d[0];

            $departDe = trim(preg_replace('/-/', '#', $departDe, 1));
            $arriveeA = trim(preg_replace('/-/', '#', $arriveeA, 1));
        }
        else {
            $date_debut_fin = null;
            $date_debut = null;

            $departDe = explode(',', trim(preg_replace('/-/', '#', $request->get('departDe'))));
            $arriveeA = explode(',', trim(preg_replace('/-/', '#', $request->get('arriveeA'))));
            $date = explode(',', $request->get('date_debut'));


            for ($i = 0; $i < count($departDe); $i++) {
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
            if (isset($availibility['Resultat']['errors']) or empty($availibility['Resultat'])) {
                $response->setContent(json_encode([
                    'error' => "Désolé, pas de résultat trouvé !",
                ]));

                $response->headers->set('Content-Type', 'application/json');
                return $response;

                /* $errors = $availibility['Resultat']['errors'];
                 $result = array_map(function ($index) use ($errors) {
                     return $errors[$index]['message'];
                 }, array_keys($errors), $errors);

                 $response->setContent(json_encode([
                     'error' => implode("<br>", $result),
                 ]));
                /* $response->headers->set('Content-Type', 'application/json');
                 return $response;*/   // erreurs xml
            }
            /*if (empty($availibility['Resultat'])) {
                $response->setContent(json_encode([
                    'error' => "Désolé, pas de résultat trouvé !",
                ]));
                $response->headers->set('Content-Type', 'application/json');
                return $response;
            }*/
            /* $twig = $this->render($this->service->checkCustomTemplate("Aerien/availibility.html.twig"), array(
                 'availibility' => $availibility,
             ))->getContent();*/


            $response->setContent(json_encode([
                //  'twig' => $twig,
                'params' => $params,
                'availibility' => $availibility
            ]));

            $response->headers->set('Content-Type', 'application/json');

            return $response;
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