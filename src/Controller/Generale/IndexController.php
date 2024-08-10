<?php

namespace App\Controller\Generale;

use App\Service\Generale;
use App\Service\WSAerien;
use App\Service\WSAuth;
use App\Service\WSCMS;
use App\Service\WSEspaceAffilie;
use App\Service\WSLocationVoiture;
use App\Service\WSSejourHotel;
use App\Twig\Extension\GeneraleExtension;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Validator\Constraints\Positive;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Annotation\Route;

class IndexController extends AbstractController
{
    public function __construct(Generale $service)
    {
        $this->service = $service;
    }

    /**
     * @Route("/", name="accueil")
     */
    public function accueil(WSCMS $WSCMS, WSSejourHotel $hotel, WSEspaceAffilie $affilie, Request $request, WSLocationVoiture $WSLocationVoiture, WSAerien $WSAerien): Response
    {
        if (isset($_SERVER['ROUTE_ACCUEIL']))
            return $this->redirectToRoute($_SERVER['ROUTE_ACCUEIL'], isset($_SERVER['PARAMS_ROUTE_ACCUEIL']) ? json_decode($_SERVER['PARAMS_ROUTE_ACCUEIL'], true) : []);

        $classes = $WSAerien->Classe();
        $classe = $request->get('classe');
        if ($request->isMethod('POST')) {
            $file = $request->files->get('image');
            $path = sha1(uniqid(mt_rand(), TRUE)) . '.' . $file->guessExtension();

            $a = $affilie->ProfileAgence()['ProfileAgence'];
            $uploadRootDir = $a['uploadRootDir'];
            $amicale = [
                'amicale' => [
                    'libelle' => '',
                    'tel' => '',
                    'fax' => '',
                    'email' => '',
                    'matriculeFiscale' => '',
                    'registreCommercie' => '',
                    'adresse' => '',
                    'path' => $path
                ]
            ];

            $a = $affilie->ProfileAgence($amicale);
            if (!isset($a['Error']))
                $file->move($uploadRootDir, $path);
        }
        /*dd($this->service);*/
        return $this->render($this->service->checkCustomTemplate('accueil.html.twig'), [
            'elements' => $WSCMS->Element()['Elements'],
            'sliders' => $WSCMS->Slider()['Sliders'],
            'hotels' => $hotel->PackTopVente()['PackTopVente'],
            'hotelsRecommandes' => $hotel->PackBonPlan()['PackBonPlan'],
            'lieux' => $WSLocationVoiture->LieuxPriseEnCharge(),
            'lieuArrivee' => $request->get('lieu_arrivee'),
            'lieuDepart' => $request->get('lieu_depart'),
            'dateDebutFin' => $request->get('date_debut_fin'),
            'dateDebut' => null,
            'dateFin' => null,
            'classes' => $classes,
            'classe' => $classe
        ]);

    }

    /**
     * @Route("/switch-connexion/{id}", name="switch_connexion")
     */
    public function switchConnexion($id, WSAuth $auth, WSEspaceAffilie $affilie)
    {
        if (!(isset($client["amicale"]["configs"]["ADMINISTRATOR_AGENCY"]) && strtoupper($client["amicale"]["configs"]["ADMINISTRATOR_AGENCY"]) == "TRUE")) {
            $this->addFlash('danger', 'accès refusé');
            return $this->render('bundles/TwigBundle/Exception/error404.html.twig');
        }

        $infosUser = $auth->infosUserAffilier(['amicale' => $id]);
        if (isset($infosUser['Error']))
            $this->addFlash('danger', $infosUser['Error']);
        else {
            $this->get('session')->set('client', $infosUser['client']);
            $this->get('session')->set('solde', $affilie->Solde());
        }

        return $this->redirect($_SERVER['HTTP_REFERER']);
    }

    /**
     * @Route("/verif-couponreduction/{produit}/{code}/{achat}/{vente}/{checkin}/{nuitees}/{hotel}",
     *     options={"expose"=true},
     *     defaults={"produit":"SHT", "hotel":null},
     *     name="verif_couponreduction")
     */
    public function verifCouponReduction($produit, $code, $achat, $vente, $checkin, $nuitees, $hotel, WSCMS $WSCMS): Response
    {
        return new JsonResponse($WSCMS->CouponReduction(['hotel' => $hotel, 'code' => $code, 'achat' => $achat, 'vente' => $vente, 'checkin' => $checkin, 'nuitees' => $nuitees, 'produit' => $produit]));
    }

    /**
     * @Route("/recu-paiement",
     *     options={"expose"=true},
     *     name="recu_paiement")
     */
    public function recuPaiement(Request $request, WSCMS $WSCMS): Response
    {
        $params = json_decode(base64_decode($_GET['params']), true);
        $client = $params['Client'];
        $reference = $params['Numéro de commande'];
        $date = $params['Date et l’heure de la transaction'];
        $montant = $params['Montant de paiement'];
        unset($params['Client'], $params['Date et l’heure de la transaction'], $params['Montant de paiement'], $params['Numéro de commande']);
        if ($request->get('email')) {
            $pdf = self::genererPDFRecuPaiement(['params' => $_GET['params']]);
            $res = $WSCMS->SendMailLibre([
                'mailToClient' => true,
                'email' => $request->get('email'),
                'subject' => "Reçu de paiement",
                'attach_base64' => [
                    'data' => base64_encode(file_get_contents($pdf)),
                    'filename' => 'reçu-paiement.pdf',
                    'contentType' => mime_content_type($pdf)
                ],
                'body' => $this->renderView($this->service->checkCustomTemplate('recu-paiement.html.twig'), [
                    'client' => $client,
                    'date' => $date,
                    'reference' => $reference,
                    'montant' => $montant,
                    'params' => $params,
                ])
            ]);
            unlink($pdf);
            if (isset($res['SendMail']['Error']))
                return new Response(0);
            return new Response($res['SendMail']);
        }

        return $this->render($this->service->checkCustomTemplate('recu-paiement.html.twig'), [
            'client' => $client,
            'date' => $date,
            'reference' => $reference,
            'montant' => $montant,
            'params' => $params,
        ]);
    }

    /**
     * @Route("/pdf-recu-paiement",
     *     options={"expose"=true},
     *     name="pdf_recu_paiement")
     */
    public function pdfRecuPaiement(): Response
    {
        $pdf = self::genererPDFRecuPaiement($_GET);
        header('Content-Description: File Transfer');
        header('Content-Disposition: attachment; filename=reçu-paiement.pdf');
        header("Content-Type: application/pdf");
        readfile($pdf);
        unlink($pdf);
        return new Response(" ");
    }

    function genererPDFRecuPaiement($data)
    {
        $url = $this->generateUrl('recu_paiement', $data, 0);
        $file = realpath("uploads");
        $ref = uniqid();
        $file .= "/recu-paiement-$ref.pdf";
        $wk = realpath("WK/wkhtmltopdf");

        exec("$wk '$url' $file 2>&1"); //2>&1 pour comprendre l'erreur exacte.
        return $file;
    }

    /**
     * @Route("/header", name="header")
     */
    public function header()
    {
        return $this->render($this->service->checkCustomTemplate('header.html.twig'));
    }

    /**
     * @Route("/footer", name="footer")
     */
    public function footer()
    {
        return $this->render($this->service->checkCustomTemplate('footer.html.twig'));
    }

    /**
     * @Route("/blogs/{categorie}/{motcle}",  name="blogs", defaults={"categorie"="all","motcle"="all"})
     */
    public function listblogs($categorie, $motcle, WSCMS $WSCMS): Response
    {
        $articles = $WSCMS->Article();

        $categories = $articles['Categories'];
        $motcles = $articles['MotCles'];
        $articles = $articles['Articles'];

        if ($categorie != 'all')
            $articles = array_filter($articles, function ($item) use ($categorie) {
                return in_array($categorie, array_column($item['categories'], 'id'));
            });
        if ($motcle != 'all')
            $articles = array_filter($articles, function ($item) use ($motcle) {
                return in_array($motcle, array_column($item['motcles'], 'id'));
            });
        return $this->render($this->service->checkCustomTemplate('blogs/liste-blogs.html.twig'), [
            'articles' => $articles,
            'categories' => $categories,
            'motcles' => $motcles,
        ]);
    }

    /**
     * @Route("/details-blog/{id}",  name="details_blog")
     */
    public function detailsblog($id, WSCMS $WSCMS): Response
    {
        return $this->render($this->service->checkCustomTemplate('blogs/detail-blogs.html.twig'), [
            'article' => $WSCMS->Article()['Articles'][$id],
            'articles' => $WSCMS->Article()['Articles']
        ]);
    }

    /**
     * @Route ("/article/{slug}", name="details-article")
     */
    public function article($slug, WSCMS $WSCMS): Response
    {
        $articles = $WSCMS->ArticlesElement()['ArticlesElement'];
        $element = array();
        $element['desktop'] = array();
        $element['mobile'] = array();
        foreach ($articles['desktop'] as $item) {
            foreach ($item['elements'] as $_element) {
                if ($_element['slug'] == $slug) {
                    $element['desktop'] = $_element;
                    break(1);
                }
            }
        }
        foreach ($articles['mobile'] as $item) {
            foreach ($item['elements'] as $_element) {
                if ($_element['slug'] == $slug) {
                    $element['mobile'] = $_element;
                    break(1);
                }
            }
        }
        return $this->render($this->service->checkCustomTemplate('articles/article.html.twig'), [
            'articleDesktop' => $element['desktop'],
            'articleMobile' => $element['mobile']
        ]);
    }

    /**
     * @Route ("/contact", name="contact")
     */
    public function contact(Request $request, GeneraleExtension $generaleExtension, WSCMS $WSCMS): Response
    {
        $infoAgence = $generaleExtension->getAgence()['information'];

        $form = $this->createFormBuilder(null, ['csrf_protection' => true])
            ->add('email', EmailType::class, array('required' => TRUE))
            ->add('nom', TextType::class, array('required' => TRUE))
            ->add('website', TextType::class, array('required' => false))
            ->add('checkRobot', TextType::class, array('required' => false))
            ->add('gsm', TextType::class, array('required' => false))
            ->add('objet', ChoiceType::class, ['choices' => ['Demande information' => 'information', 'Reclamation' => 'reclamation',],])
            ->add('piecejoint', TextareaType::class, array('required' => false))
            ->add('message', TextareaType::class, array('required' => TRUE))
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {
                    $data = $form->getData();
                    if (!empty($data['website']))
                        return new Response("no web site");
                    $body = $this->renderView($this->service->checkCustomTemplate('contact_mail_body.html.twig'), array(
                        'nom' => $data['nom'],
                        'gsm' => $data['gsm'],
                        'message' => $data['message'],
                        'objet' => $data['objet'],
                        'email' => $data['email'],
                    ));
                    $params = array(
                        'checkRobot' => $data['checkRobot'],
                        'email' => $data['email'],
                        'subject' => $data['message'],
                        'attach_base64' => json_decode($data['piecejoint'], true),
                        'body' => $body
                    );

                    $result = $WSCMS->SendMailLibre($params);

                    if ($result['SendMail'] == 1) {
                        $msg = "<span style='color:green;font-size: 14px;'>Votre message a été Envoyé avec succès !</span>";
                        $this->addFlash('success', 'Félicitation votre message a été envoyé avec succès! ');
                        return $this->redirectToRoute('contact_ok');
                    } else
                        $msg = '<span style="color:red;font-size: 14px;">Echèc d\'envoi</span>';
                } catch (\Exception $e) {
                    $msg = '<span style="color:red">' . $e->getMessage() . '</span>';
                }
            } else
                $msg = '<span style="color:red;font-size: 14px;">' . (string)$form->getErrors(true, false) . '</span>';

            return new Response($msg);
        }

        $configAffichage = array();
        if (!is_null($WSCMS->ConfigFrontOffice()))
            $configAffichage = $WSCMS->ConfigFrontOffice()['ConfigFrontOffice'];
        return $this->render($this->service->checkCustomTemplate('contact.html.twig'), array(
            'infoAgence' => $infoAgence,
            'form' => $form->createView(),
            'configAffichage' => $configAffichage,

        ));
    }

    /**
     * @Route ("/envoi=Ok", name="contact_ok")
     */
    public function contact_ok()
    {
        return $this->render($this->service->checkCustomTemplate('contact_ok.html.twig'));
    }

    /**
     * @Route ("/sendPayment", name="sendPayment")
     */
    public function sendPayments(Request $request, GeneraleExtension $generaleExtension, WSCMS $WSCMS): Response
    {
        $infoAgence = $generaleExtension->getAgence()['information'];

        $tabDevise = [];

        foreach ($generaleExtension->getDevise() as $dev) {
            $tabDevise = array_merge($tabDevise, [$dev["code"] => $dev["libelle"]]);
        }

        $form = $this->createFormBuilder(null, ['csrf_protection' => true])
            ->add('montant', TextType::class, array('required' => TRUE))
            ->add('devise', ChoiceType::class, ['choices' => $tabDevise])
            ->add('paiement', ChoiceType::class, ['choices' => [
                'Séjour Hotel en Tunisie' => 'Séjour Hotel en Tunisie',
                'Voyages Organisés' => 'Voyages Organisés',
                'Programmes & activités' => 'Programmes & activités',
                'Billetterie' => 'Billetterie',
                'Maritime' => 'Maritime',
                'Transfert' => 'Transfert',
                'ResaBooking' => 'ResaBooking',
                'Réservation Divers' => 'Réservation Divers',
                'Mice' => 'Mice',
                'Séjour Hotel à  l \'Etranger' => 'Séjour Hotel à  l \'Etranger',
                'Bien-être' => 'Bien-être',
                'Location de voiture' => 'Location de voiture',],])
            ->add('mode', ChoiceType::class, ['choices' => ['Virement bancaire' => 'Virement bancaire', 'Versement bancaire' => 'Versement bancaire',],])
            ->add('note', TextareaType::class, array('required' => true))
            ->add('piecejoint', TextareaType::class, array('required' => false))
            ->add('checkRobot', TextType::class, array('required' => false))
            ->add('code_formulaire', HiddenType::class, array('required' => false, 'data' => 'Formulaire_Payment',))
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                /* dd($_POST);*/
                try {
                    $data = $form->getData();
                    $body = $this->renderView($this->service->checkCustomTemplate('sendPayment_mail_body.html.twig'), array(
                        'montant' => $data['montant'],
                        'devise' => $data['devise'],
                        'paiement' => $data['paiement'],
                        'mode' => $data['mode'],
                        'note' => $data['note'],
                    ));
                    $params = array(
                        'checkRobot' => $data['checkRobot'],
                        'subject' => $data['note'],
                        'post' => $_POST,
                        'code_formulaire' => $data['code_formulaire'],
                        'attach_base64' => json_decode($data['piecejoint'], true),
                        'body' => $body
                    );

                    $result = $WSCMS->SendMailLibre($params);

                    /* dd($data,$params,$result);*/

                    if ($result['SendMail'] == 1)
                        $msg = "<span style='color:green;font-size: 14px;'>Votre message a été Envoyé avec succès !</span>";
                    else
                        $msg = '<span style="color:red;font-size: 14px;">Echèc d\'envoi</span>';
                } catch (\Exception $e) {
                    $msg = '<span style="color:red">' . $e->getMessage() . '</span>';
                }
            } else
                $msg = '<span style="color:red;font-size: 14px;">' . (string)$form->getErrors(true, false) . '</span>';

            return new Response($msg);
        }

        $configAffichage = array();
        if (!is_null($WSCMS->ConfigFrontOffice()))
            $configAffichage = $WSCMS->ConfigFrontOffice()['ConfigFrontOffice'];
        return $this->render($this->service->checkCustomTemplate('sendPayment.html.twig'), array(
            'infoAgence' => $infoAgence,
            'form' => $form->createView(),
            'configAffichage' => $configAffichage,

        ));
    }


    /**
     * @Route("/landing-page/{slug}",  name="landing_page")
     */
    public function landingPage($slug, WSSejourHotel $hotel): Response
    {
        $banner = "{$this->service->domaineBack()}/file_manager/source/landing.webp";
        if (strpos($slug, '-pack-bon-plan') !== false) {

            $packBonPlan = array_column($hotel->PackBonPlan()['PackBonPlan'], null, 'categorieId')[explode('-', $slug)[0]];
            $flashPromo = ['libelle' => $packBonPlan['categorie']];
            $hotels = $packBonPlan['element'];

            $hotels = array_map(function ($hotel) {
                return [
                    'libelle' => $hotel['hotel']['libelle'],
                    'sulg' => $hotel['hotel']['slug'],
                    'photo' => $hotel['hotel']['photo'],
                    'prix' => $hotel['prix'],
                    'lbl_arrangement' => $hotel['libelle_arrg'],
                    'code_arrangement' => $hotel['code_arrg'],
                    'idhotel' => $hotel['hotel']['id'],
                    'image' => $hotel['image'],
                    'etiquetteHotel' => $hotel['etiquetteHotel'],
                    'star' => $hotel['hotel']['categorie']['nombre_etoiles'],
                    'ville' => $hotel['hotel']['ville']['libelle'],
                    'checkin' => date('Y-m-d')
                    /*'source' => $hotel['hotel']['source'],*/

                ];
            },
                $hotels);

            $details = $hotels;

        } else {
            $flashPromo = $hotel->FlashPromo()['FlashPromo'][$slug];
            $banner = $flashPromo['bannier'];

            $details = $hotels = array_map(function ($hotel) {
                $checkin = date('Y-m-d');
                if ($hotel['firstCheckIn'] and new \DateTime($hotel['firstCheckIn']) >= new \DateTime())
                    $checkin = $hotel['firstCheckIn'];
                return [
                    'libelle' => $hotel['libelle'],
                    'sulg' => $hotel['slug'],
                    'photo' => $hotel['image'],
                    'prix' => $hotel['prix'],
                    'lbl_arrangement' => $hotel['libelleArrg'],
                    'code_arrangement' => $hotel['codeArrg'],
                    'idhotel' => $hotel['idHotel'],
                    'image' => $hotel['image'],
                    'etiquetteHotel' => $hotel['etiquetteHotel'],
                    'star' => $hotel['star'],
                    'ville' => $hotel['ville'],
                    'checkin' => $checkin
                ];
            },
                $flashPromo['hotels']);
        }


        return $this->render($this->service->checkCustomTemplate('SejourHotel/landing-page.html.twig'),
            [
                'details' => $details,
                'banner' => $banner,
                'info' => $flashPromo
            ]);
    }

    /**
     * showVoyage
     * showCircuits
     * showTopHotelTunisie (topventes)
     * showHotelsRecommandes (bonplan)
     * showPackPromo (promo)
     * showOmra
     * showHTML
     * showHTML2
     * showHTML3
     */
    public function showvoyage(WSCMS $WSCMS): Response
    {
        $groupeCategories = $WSCMS->Element()['Elements'];
        $elements = array();
        foreach ($groupeCategories as $groupeCategory) {
            if ($groupeCategory['groupeCategorie'] == 'voyage')
                foreach ($groupeCategory['categories'] as $category) {
                    $elements['titreBloc'] = $groupeCategory['titre'];
                    $elements['description'] = $groupeCategory['description'];
                    $elements['image1'] = $groupeCategory['image1'];
                    if ($category['code'] == 'voyage') {
                        $elements['elements'] = $category['elements'];
                    }
                }
        }
        return $this->render($this->service->checkCustomTemplate('showVoyage.html.twig'), ['groupe' => $elements]);

    }

    public function showcircuits(WSCMS $WSCMS): Response
    {
        $groupeCategories = $WSCMS->Element()['Elements'];
        $elements = array();
        foreach ($groupeCategories as $groupeCategory) {
            if ($groupeCategory['groupeCategorie'] == 'circuits')
                foreach ($groupeCategory['categories'] as $category) {
                    $elements['titreBloc'] = $groupeCategory['titre'];
                    $elements['description'] = $groupeCategory['description'];
                    $elements['image1'] = $groupeCategory['image1'];
                    if ($category['code'] == 'circuits') {
                        $elements['elements'] = $category['elements'];
                    }
                }

        }

        return $this->render($this->service->checkCustomTemplate('showCircuits.html.twig'), ['groupe' => $elements]);

    }

    public function showTopHotelTunisie(WSCMS $WSCMS, WSSejourHotel $hotel): Response
    {
        $groupeCategories = $WSCMS->Element()['Elements'];
        $elements = array();
        foreach ($groupeCategories as $groupeCategory) {
            if ($groupeCategory['groupeCategorie'] == 'TopHotelTunisie') {
                foreach ($groupeCategory['categories'] as $category) {
                    $elements['titreBloc'] = $groupeCategory['titre'];
                    $elements['description'] = $groupeCategory['description'];
                    $elements['image1'] = $groupeCategory['image1'];
                }


            }
        }
        return $this->render($this->service->checkCustomTemplate('show-hotels-tunisie.html.twig'), ['groupe' => $elements, 'hotels' => $hotel->PackTopVente()['PackTopVente']]);
    }

    public function showPackPromo(WSCMS $WSCMS, WSSejourHotel $hotel): Response
    {
        $groupeCategories = $WSCMS->Element()['Elements'];
        $elements = array();
        foreach ($groupeCategories as $groupeCategory) {
            if ($groupeCategory['groupeCategorie'] == 'PackPromo') {
                foreach ($groupeCategory['categories'] as $category) {
                    $elements['titreBloc'] = $groupeCategory['titre'];
                    $elements['description'] = $groupeCategory['description'];
                    $elements['image1'] = $groupeCategory['image1'];
                }

            }
        }
        return $this->render($this->service->checkCustomTemplate('show-hotels-promo.html.twig'), ['groupe' => $elements, 'hotels' => $hotel->PackPromo()['PackPromo']]);
    }

    /**/
    public function showTarifsChambre(?int $id_hotel, WSCMS $WSCMS, WSSejourHotel $hotel): Response
    {
        $groupeCategories = $WSCMS->Element()['Elements'];

        $elements = array();
        foreach ($groupeCategories as $groupeCategory) {
            if ($groupeCategory['groupeCategorie'] == 'TarifsChambre') {
                foreach ($groupeCategory['categories'] as $category) {
                    $elements['titreBloc'] = $groupeCategory['titre'];
                    $elements['description'] = $groupeCategory['description'];
                    $elements['image1'] = $groupeCategory['image1'];
                }


            }
        }
        return $this->render($this->service->checkCustomTemplate('show-tarifschambre.html.twig'), ['groupe' => $elements, 'hotels' => $hotel->TarifsChambre(['Hotel' => $id_hotel])['TarifsChambre']]);
    }

    /**/


    public function showhotelsRecommandes(WSCMS $WSCMS, WSSejourHotel $hotel): Response
    {
        $groupeCategories = $WSCMS->Element()['Elements'];
        $elements = array();
        foreach ($groupeCategories as $groupeCategory) {
            if ($groupeCategory['groupeCategorie'] == 'hotelsRecommandes') {
                foreach ($groupeCategory['categories'] as $category) {
                    $elements['titreBloc'] = $groupeCategory['titre'];
                    $elements['description'] = $groupeCategory['description'];

                }


            }
        }
        return $this->render($this->service->checkCustomTemplate('show-hotels-recommande.html.twig'), ['groupe' => $elements, 'hotels' => $hotel->PackBonPlan()['PackBonPlan']]);

    }

    public function showFlashPromo(WSCMS $WSCMS, WSSejourHotel $hotel): Response
    {
        $groupeCategories = $WSCMS->Element()['Elements'];
        $elements = array();
        foreach ($groupeCategories as $groupeCategory) {
            if ($groupeCategory['groupeCategorie'] == 'FlashPromo') {
                foreach ($groupeCategory['categories'] as $category) {
                    $elements['titreBloc'] = $groupeCategory['titre'];
                    $elements['description'] = $groupeCategory['description'];
                    $elements['image1'] = $groupeCategory['image1'];
                }
            }
        }
        return $this->render($this->service->checkCustomTemplate('show-flash-promo.html.twig'), ['groupe' => $elements, 'hotels' => $hotel->FlashPromo()['FlashPromo']]);
    }

    public function showOmra(WSCMS $WSCMS): Response
    {
        $groupeCategories = $WSCMS->Element()['Elements'];
        $elements = array();
        foreach ($groupeCategories as $groupeCategory) {
            if ($groupeCategory['groupeCategorie'] == 'Omra')
                foreach ($groupeCategory['categories'] as $category) {
                    $elements['titreBloc'] = $groupeCategory['titre'];
                    $elements['description'] = $groupeCategory['description'];
                    $elements['image1'] = $groupeCategory['image1'];
                    if ($category['code'] == 'Omra') {
                        $elements['elements'] = $category['elements'];
                    }
                }

        }
        return $this->render($this->service->checkCustomTemplate('showOmra.html.twig'), ['groupe' => $elements]);
    }

    public function showHTML(WSCMS $WSCMS): Response
    {
        $groupeCategories = $WSCMS->Element()['Elements'];
        $motGroupe = "HTML";
        $groupeCategories = current(array_filter($groupeCategories, function ($item) use ($motGroupe) {
            return in_array($motGroupe, $item);
        }));

        $blocHtml = $WSCMS->BlocHtml()['BlocsHtml']['BlocHtml1'];
        return $this->render($this->service->checkCustomTemplate('showBlocHTML.html.twig'), ['blocsHtml' => $blocHtml]);
    }

    public function showHTML2(WSCMS $WSCMS): Response
    {
        $groupeCategories = $WSCMS->Element()['Elements'];
        $motGroupe = "HTML2";
        $groupeCategories = current(array_filter($groupeCategories, function ($item) use ($motGroupe) {
            return in_array($motGroupe, $item);
        }));

        $blocHtml = $WSCMS->BlocHtml()['BlocsHtml']['BlocHtml2'];
        return $this->render($this->service->checkCustomTemplate('showBlocHTML2.html.twig'), ['blocsHtml' => $blocHtml]);
    }

    public function showHTML3(WSCMS $WSCMS): Response
    {
        $groupeCategories = $WSCMS->Element()['Elements'];
        $motGroupe = "HTML3";
        $groupeCategories = current(array_filter($groupeCategories, function ($item) use ($motGroupe) {
            return in_array($motGroupe, $item);
        }));

        $blocHtml = $WSCMS->BlocHtml()['BlocsHtml']['BlocHtml3'];
        return $this->render($this->service->checkCustomTemplate('showBlocHTML3.html.twig'), ['blocsHtml' => $blocHtml]);
    }


    /**
     * @Route ("/contact_us", name="contact_us")
     */
    public function contactNos(WSCMS $WSCMS): Response
    {
        $groupeCategories = $WSCMS->Element()['Elements'];
        $elements = array();
        foreach ($groupeCategories as $groupeCategory) {
            if ($groupeCategory['groupeCategorie'] == 'ContactNos')
                foreach ($groupeCategory['categories'] as $category) {
                    $elements['titreBloc'] = $groupeCategory['titre'];
                    $elements['description'] = $groupeCategory['description'];
                    $elements['image1'] = $groupeCategory['image1'];
                    if ($category['code'] == 'ContactNos') {
                        $elements['elements'] = $category['elements'];
                    }
                }
        }

        return $this->render($this->service->checkCustomTemplate('contact-nos.html.twig'), ['groupe' => $elements]);
    }


    /**
     * @Route ("/condition-vente/{produit}",name="condition_vente")
     */
    public function conditionVente($produit, WSCMS $WSCMS): Response
    {
        return new Response($WSCMS->ConditionVente()['ConditionVente'][$produit]["texte"]);
    }

    /**
     * @Route("/voyage-carte", name="voyage-carte")
     */
    public function voyagecarte(Request $request, GeneraleExtension $generaleExtension, WSCMS $WSCMS): Response
    {
        $form = $this->createFormBuilder()
            ->add('email', EmailType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Entrer votre email'
                ]
            ))
            ->add('nom', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'nom & prénom'
                ]
            ))
//        ->add('avatar', FileType::class, array(
//            'required' => TRUE,
//            ))
            ->add('start', DateType::class, array(
                'required' => TRUE,
                'format' => 'yyyy-MM-dd',
                'widget' => 'single_text',
            ))
            ->add('adresse', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Entrer votre adresse'
                ]
            ))
            ->add('destination', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Entrer votre Destination'
                ]
            ))
            ->add('tel', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Entrer votre Téléphone'
                ]
            ))
            ->add('subject', TextareaType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Commentaire'
                ]
            ));
        $form = $form->getForm();
        if ($request->isMethod('POST') && $request->isXmlHttpRequest()) {

            try {
                parse_str($request->request->get('form'), $form);
                $data = $form['form'];

                /* dd($data);*/
                $body = $this->renderView('FrontCommun/formulaire_mail_body.html.twig', array(
                    'nom' => $data['nom'],
                    'start' => $data['start'],
                    /*                    'avatar' => $data['avatar'],*/
                    'email' => $data['email'],
                    'adresse' => $data['adresse'],
                    'destination' => $data['destination'],
                    'tel' => $data['tel'],
                    'subject' => $data['subject'],
                ));
                $params = array(
                    'email' => $data['email'],
                    'subject' => $data['subject'],
                    'body' => $body,
                );
                $result = $WSCMS->SendMailLibre($params);
                $params['mailToClient'] = true;
                $result = $WSCMS->SendMailLibre($params);

            } catch (\Exception $e) {
                $msg = '<span style="color:red">' . $e->getMessage() . '</span>';
                return new Response($msg);
            }

            if ($result != 0) {
                $msg = "<span style='color:green'>Votre message a été Envoyé avec succès !</span>";
            } else {
                $msg = '<span style="color:red">Echèc d\'envoi</span>';
            }
            return new Response($msg);
        }
        $configAffichage = array();
        if (!is_null($WSCMS->ConfigFrontOffice()))
            $configAffichage = $WSCMS->ConfigFrontOffice()['ConfigFrontOffice'];
        return $this->render($this->service->checkCustomTemplate('demande_voyage_carte.html.twig'), array(
            'form' => $form->createView(),
            'configAffichage' => $configAffichage,

        ));
    }

    /**
     * @Route("/inscriptioncomite", name="inscription-comite")
     */
    public function inscriptioncomite(Request $request, GeneraleExtension $generaleExtension, WSCMS $WSCMS): Response
    {
        $form = $this->createFormBuilder()
            ->add('email', EmailType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Entrer votre email'
                ]
            ))
            ->add('nom_agence', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Nom du comité ou de l’Amicale'
                ]
            ))
            ->add('nom', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Nom du Contact'
                ]
            ))
            ->add('num_adh', IntegerType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Nombre d’adhérent'
                ]
            ))
            ->add('civ', ChoiceType::class, [
                    'choices' => [
                        "Mr" => "Mr",
                        "Mme" => "Mme",
                        "Mlle" => "Mlle",
                    ]
                ]
            )
//        ->add('avatar', FileType::class, array(
//            'required' => TRUE,
//            ))

            ->add('adresse', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Entrer votre adresse'
                ]
            ))
            ->add('tel', IntegerType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Entrer votre Téléphone'
                ]
            ))
            ->add('subject', HiddenType::class, [
                'data' => 'demande-inscription',
            ]);


        $form = $form->getForm();
        if ($request->isMethod('POST') && $request->isXmlHttpRequest()) {

            try {
                parse_str($request->request->get('form'), $form);
                $data = $form['form'];

                /* dd($data);*/
                $body = $this->renderView('FrontCommun/formulaire_mail_body.html.twig', array(
                    'nom_agence' => $data['nom_agence'],
                    'nom' => $data['nom'],
                    'num_adh' => $data['num_adh'],
                    'civ' => $data['civ'],
                    'email' => $data['email'],
                    'adresse' => $data['adresse'],

                    'tel' => $data['tel'],
                    'subject' => $data['subject'],

                ));
                $params = array(
                    'email' => $data['email'],

                    'subject' => $data['subject'],
                    'body' => $body,
                );
                $result = $WSCMS->SendMailLibre($params);
                $params['mailToClient'] = true;
                $result = $WSCMS->SendMailLibre($params);

            } catch (\Exception $e) {
                $msg = '<span style="color:red">' . $e->getMessage() . '</span>';
                return new Response($msg);
            }

            if ($result != 0) {
                $msg = "<span style='color:green'>Votre message a été Envoyé avec succès !</span>";
            } else {
                $msg = '<span style="color:red">Echèc d\'envoi</span>';
            }
            return new Response($msg);
        }
        $configAffichage = array();
        if (!is_null($WSCMS->ConfigFrontOffice()))
            $configAffichage = $WSCMS->ConfigFrontOffice()['ConfigFrontOffice'];
        return $this->render($this->service->checkCustomTemplate('demande_commite.html.twig'), array(
            'form' => $form->createView(),
            'configAffichage' => $configAffichage,

        ));
    }

    /**
     * @Route("/demande_voyage_groupe", name="demande_voyage_groupe")
     */
    public function voyage_groupe(Request $request, GeneraleExtension $generaleExtension, WSCMS $WSCMS): Response
    {
        $form = $this->createFormBuilder()
            ->add('email', EmailType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Entrer votre email'
                ]
            ))
            ->add('Type_groupe', ChoiceType::class, array(
                'required' => TRUE,
                'choices' => [
                    "Groupe d'amis" => "Groupe d'amis",
                    "Association" => "Association",
                    "entreprise" => "entreprise",
                ]
            ))
            /* ->add('destination', ChoiceType::class, array(
                 'required' => TRUE,
                 'destination' => [
                     "Ain Draham" => "Ain Draham",
                     "Bizerte" => "Bizerte",
                     "Djerba" => "Djerba",
                     "Douz" => "Douz",
                     "El Jem" => "El Jem",
                     "Gafsa" => "Gafsa",
                     "Gammarth" => "Gammarth",
                     "Hammamet" => "Hammamet",
                     "Kairouan" => "Kairouan",
                     "Mahdia" => "Mahdia",
                     "Monastir" => "Monastir",
                     "Nabeul" => "Nabeul",
                     "Sbeitla" => "Sbeitla",
                     "Sfax" => "Sfax",
                     "Sousse" => "Sousse",
                     "Tabarka" => "Tabarka",
                     "Tozeur" => "Tozeur",
                     "Tunis" => "Tunis",
                     "Zarzis" => "Zarzis",
                 ]
             ))*/
            ->add('nom_hotel', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Nom de Hôtel ou catégorie'
                ]
            ))
            ->add('start', DateType::class, array(
                'required' => TRUE,
                'format' => 'yyyy-MM-dd',
                'widget' => 'single_text',
            ))
            ->add('civ', ChoiceType::class, [
                    'choices' => [
                        "Mr" => "Mr",
                        "Mme" => "Mme",
                        "Mlle" => "Mlle",
                    ]
                ]
            )
            ->add('num_participants', IntegerType::class, array(
                'mapped' => false,
                'required' => false,
                'constraints' => [new Positive()],
                'attr' => [
                    'min' => 20
                ]
            ))
            ->add('num_nuite', IntegerType::class, array(
                'mapped' => false,
                'required' => false,
                'constraints' => [new Positive()],
                'attr' => [
                    'min' => 1
                ]
            ))
            ->add('num_budget', IntegerType::class, array(
                'mapped' => false,
                'required' => false,
                'constraints' => [new Positive()],
                'attr' => [
                    'placeholder' => 'Budget/personne'
                ]
            ))
            ->add('formule', ChoiceType::class, [
                    'choices' => [
                        "Logement Petit Déjeuner" => "Logement Petit Déjeuner",
                        "Demi Pension" => "Demi Pension",
                        "Pension Complète" => "Pension Complète",
                        "Tous compris" => "Tous compris",
                    ]
                ]
            )
            ->add('demandespec', TextareaType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Demande spécifique'
                ]
            ))
//        ->add('avatar', FileType::class, array(
//            'required' => TRUE,
//            ))
            ->add('nom', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Nom & prénom'
                ]
            ))
            ->add('adresse', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Entrer votre adresse'
                ]
            ))
            ->add('tel', IntegerType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Entrer votre Téléphone'
                ]
            ))
            ->add('subject', HiddenType::class, [
                'data' => 'demande-groupe-voyage',
            ]);


        $form = $form->getForm();
        if ($request->isMethod('POST') && $request->isXmlHttpRequest()) {

            try {
                parse_str($request->request->get('form'), $form);
                $data = $form['form'];

                /* dd($data);*/
                $body = $this->renderView('FrontCommun/formulaire_mail_body.html.twig', array(
                    'Type_groupe' => $data['Type_groupe'],

                    'num_participants' => $data['num_participants'],

                    'email' => $data['email'],
                    'civ' => $data['civ'],
                    'nom_hotel' => $data['nom_hotel'],
                    'nom' => $data['nom'],
                    'num_nuite' => $data['num_nuite'],
                    'tel' => $data['tel'],
                    'start' => $data['start'],
                    'formule' => $data['formule'],
                    'num_budget' => $data['num_budget'],
                    'adresse' => $data['adresse'],
                    'subject' => $data['subject'],
                    'demandespec' => $data['demandespec'],

                ));
                $params = array(
                    'email' => $data['email'],

                    'subject' => $data['subject'],
                    'body' => $body,
                );
                $result = $WSCMS->SendMailLibre($params);
                $params['mailToClient'] = true;
                $result = $WSCMS->SendMailLibre($params);

            } catch (\Exception $e) {
                $msg = '<span style="color:red">' . $e->getMessage() . '</span>';
                return new Response($msg);
            }

            if ($result != 0) {
                $msg = "<span style='color:green'>Votre message a été Envoyé avec succès !</span>";
            } else {
                $msg = '<span style="color:red">Echèc d\'envoi</span>';
            }
            return new Response($msg);
        }
        $configAffichage = array();
        if (!is_null($WSCMS->ConfigFrontOffice()))
            $configAffichage = $WSCMS->ConfigFrontOffice()['ConfigFrontOffice'];
        return $this->render($this->service->checkCustomTemplate('formulaire_voyage_groupe.html.twig'), array(
            'form' => $form->createView(),
            'configAffichage' => $configAffichage,

        ));
    }


    /**
     * @Route("/omra", name="omra")
     */
    public function omra(Request $request, GeneraleExtension $generaleExtension, WSCMS $WSCMS): Response
    {
        $form = $this->createFormBuilder()
            ->add('email', EmailType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Entrer votre email'
                ]
            ))
            ->add('nom', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'nom & prénom'
                ]
            ))
//        ->add('avatar', FileType::class, array(
//            'required' => TRUE,
//            ))
            ->add('start', DateType::class, array(
                'required' => TRUE,
                'format' => 'yyyy-MM-dd',
                'widget' => 'single_text',
            ))
            ->add('adresse', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Entrer votre adresse'
                ]
            ))
            ->add('tel', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Entrer votre Téléphone'
                ]
            ))
            ->add('subject', TextareaType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Commentaire'
                ]
            ));
        $form = $form->getForm();
        if ($request->isMethod('POST') && $request->isXmlHttpRequest()) {

            try {
                parse_str($request->request->get('form'), $form);
                $data = $form['form'];

                /* dd($data);*/
                $body = $this->renderView('FrontCommun/formulaire_mail_body.html.twig', array(
                    'nom' => $data['nom'],
                    'start' => $data['start'],
                    /*                    'avatar' => $data['avatar'],*/
                    'email' => $data['email'],
                    'adresse' => $data['adresse'],
                    'tel' => $data['tel'],
                    'subject' => $data['subject'],
                ));
                $params = array(
                    'email' => $data['email'],
                    'subject' => $data['subject'],
                    'body' => $body,
                );
                $result = $WSCMS->SendMailLibre($params);
                $params['mailToClient'] = true;
                $result = $WSCMS->SendMailLibre($params);

            } catch (\Exception $e) {
                $msg = '<span style="color:red">' . $e->getMessage() . '</span>';
                return new Response($msg);
            }

            if ($result != 0) {
                $msg = "<span style='color:green'>Votre message a été Envoyé avec succès !</span>";
            } else {
                $msg = '<span style="color:red">Echèc d\'envoi</span>';
            }
            return new Response($msg);
        }
        $configAffichage = array();
        if (!is_null($WSCMS->ConfigFrontOffice()))
            $configAffichage = $WSCMS->ConfigFrontOffice()['ConfigFrontOffice'];
        return $this->render($this->service->checkCustomTemplate('demande_omra.html.twig'), array(
            'form' => $form->createView(),
            'configAffichage' => $configAffichage,
        ));
    }


    /**
     * @Route("/omra-carte", name="omra_carte_form")
     */
    public function formOmraCarte(Request $request, GeneraleExtension $generaleExtension, WSCMS $WSCMS): Response
    {

        $infoAgence = $generaleExtension->getAgence()['information'];
        $form = $this->createFormBuilder(null, ['csrf_protection' => true])
            ->add('nombre_adultes', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Nombre adulte'
                ]
            ))
            ->add('nombre_enfant', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Nombre d enfant'
                ]
            ))
            ->add('nombre_bebe', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Nombre bébés'
                ]
            ))
            ->add('civilite', ChoiceType::class, [
                'choices' => [
                    'Mr' => 'Mr',
                    'Mme' => 'Mme',
                    'Mlle' => 'Mlle',
                ]

            ])
            ->add('nom', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'nom & prénom'
                ]
            ))
            ->add('tel', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Entrer votre Téléphone'
                ]
            ))
            ->add('email', EmailType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Entrer votre email'
                ]
            ))
            ->add('ville_depart', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'ville départ'
                ]
            ))
            ->add('date_depart', DateType::class, array(
                'required' => TRUE,
                'format' => 'yyyy-MM-dd',
                'widget' => 'single_text',
            ))
            ->add('chambre_type', ChoiceType::class, [
                'choices' => [
                    'Single' => 'Single',
                    'Double' => 'Double',
                    'Triple' => 'Triple',
                    'Quadruple' => 'Quadruple',
                    'Junior suite' => 'Junior suite',
                    'Deluxe suite' => 'Deluxe suite',
                    'Royal suite' => 'Royal suite'
                ]
            ])
            ->add('visa_type', ChoiceType::class, [
                'choices' => [
                    'Touristique' => 'Touristique',
                    'Hajj' => 'Hajj',
                    'Schengen' => 'Triple',
                    'Quadruple' => 'Schengen',
                    'Omra' => 'Omra',
                    'Américain (USA)' => 'Américain (USA)'

                ]
            ])
            ->add('list_hotel_makka', ChoiceType::class, [
                'choices' => [
                    'Swissotel Al Maqam Makkah' => 'Swissotel Al Maqam Makkah',
                    'Swissotel Makkah' => 'Swissotel Makkah',
                    'Al Shohada Hotel' => 'Al Shohada Hotel',
                    'Jabal Omar Hyatt Regency Makkah' => 'Jabal Omar Hyatt Regency Makkah',
                    'Fairmont Makkah Clock Royal Tower' => 'Fairmont Makkah Clock Royal Tower',
                    'Raffles Makkah Palace' => 'Raffles Makkah Palace',
                    'Anjum Hotel Makkah' => 'Anjum Hotel Makkah',
                    'Pullman Zamzam Makkah' => 'Pullman Zamzam Makkah',
                    'Hilton Makkah' => 'Hilton Makkah',
                    'Shaza Makkah' => 'Shaza Makkah',
                    'Sheraton Makkah ' => 'Sheraton Makkah ',

                ]
            ])
            ->add('list_hotel_medine', ChoiceType::class, [
                'choices' => [
                    'Swissotel Madinah Hilton' => 'Swissotel Madinah Hilton',
                    ' Intercontinental Madinah-Dar Al Iman' => ' Intercontinental Madinah-Dar Al Iman',
                    'Hôtel pullman Zamzam Madinah' => 'Hôtel pullman Zamzam Madinah',
                    'Sofitel Shahd Al Madinah' => 'Sofitel Shahd Al Madinah',
                    'Intercontinental Dar Al Hijra' => 'Intercontinental Dar Al Hijra',
                    'Intercontinental Madinah-Dar Al Iman' => 'Intercontinental Madinah-Dar Al Iman',
                    'Dar Al Taqwa Hotel Madinah' => 'Dar Al Taqwa Hotel Madinah',
                    'Pullman Zamzam Makkah' => 'Pullman Zamzam Makkah',
                    'The Oberoi, Madina' => 'The Oberoi, Madina'

                ]
            ])
            ->add('type_transfert', ChoiceType::class, [
                'choices' => [
                    'TGV' => 'TGV',
                    'VOITURE' => 'VOITURE'
                ]
            ])
            ->add('nbr_jour_makka', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Nombre de jour makka'
                ]
            ))
            ->add('nbr_jour_medina', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Nombre de jour medine'
                ]
            ))
            ->add('subject', TextareaType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Commentaire'
                ]
            ))
            ->add('code_formulaire', HiddenType::class,
                array(
                    'required' => false,
                    'data' => 'Formulaire_Omra_carte',
                ));

        $form = $form->getForm();
        $form->handleRequest($request);

        if ($request->isMethod('POST') && $request->isXmlHttpRequest()) {

            try {
                $data = $form->getData();
                $body = $this->renderView($this->service->checkCustomTemplate('formulaire_mail_omra_carte.html.twig'), array(
                    'nom' => $data['nom'],
                    'date_depart' => $data['date_depart']->format('Y-m-d'),
                    'ville_depart' => $data['ville_depart'],
                    'email' => $data['email'],
                    'nombre_adultes' => $data['nombre_adultes'],
                    'nombre_enfant' => $data['nombre_enfant'],
                    'nombre_bebe' => $data['nombre_bebe'],
                    'civilite' => $data['civilite'],
                    'tel' => $data['tel'],
                    'chambre_type' => $data['chambre_type'],
                    'visa_type' => $data['visa_type'],
                    'list_hotel_makka' => $data['list_hotel_makka'],
                    'list_hotel_medine' => $data['list_hotel_medine'],
                    'type_transfert' => $data['type_transfert'],
                    'nbr_jour_makka' => $data['nbr_jour_makka'],
                    'nbr_jour_medina' => $data['nbr_jour_medina'],
                    'subject' => $data['subject'],
                ));
                $params = array(
                    'subject' => $data['subject'],
                    'email' => $data['email'],
                    'post' => $_POST,
                    'code_formulaire' => $data['code_formulaire'],
                    'body' => $body
                );

//                dd( $params);
//                $result = $WSCMS->SendMailLibre($params);
                $params['mailToClient'] = true;
                $result = $WSCMS->SendMailLibre($params);

            } catch (\Exception $e) {
                $msg = '<span style="color:red">' . $e->getMessage() . '</span>';
                return new Response($msg);
            }

            if ($result != 0) {
                $msg = "<span style='color:green'>Votre message a été Envoyé avec succès !</span>";
            } else {
                $msg = '<span style="color:red">Echèc d\'envoi</span>';
            }
            return new Response($msg);
        }

        $configAffichage = array();
        if (!is_null($WSCMS->ConfigFrontOffice()))
            $configAffichage = $WSCMS->ConfigFrontOffice()['ConfigFrontOffice'];
        return $this->render($this->service->checkCustomTemplate('formulaire_omra_carte.html.twig'), array(
            'infoAgence' => $infoAgence,
            'form' => $form->createView(),
            'configAffichage' => $configAffichage,
        ));
    }


    /**
     * @Route("/vol", name="vol")
     */
    public function vol(Request $request, GeneraleExtension $generaleExtension, WSCMS $WSCMS): Response
    {
        if (isset($_SERVER['FLIGHTS_WORLDSOFT_SUB_DOMAINE']))
            return $this->redirect($_SERVER['FLIGHTS_WORLDSOFT_SUB_DOMAINE']);

        $form = $this->createFormBuilder()
            ->add('email', EmailType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Entrer votre email'
                ]
            ))
            ->add('nom', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'nom & prénom'
                ]
            ))->add('depart', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'ville départ'
                ]
            ))
            ->add('datedepart', DateType::class, array(
                'required' => TRUE,
                'format' => 'yyyy-MM-dd',
                'widget' => 'single_text',
            ))->add('datearrive', DateType::class, array(
                'required' => TRUE,
                'format' => 'yyyy-MM-dd',
                'widget' => 'single_text',
            ))
            ->add('arrive', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'ville arrivée'
                ]
            ))
            ->add('tel', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Entrer votre Téléphone'
                ]
            ))
            ->add('company', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Compagnie souhaitée'
                ]
            ))
            ->add('passager', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Nom passager'
                ]
            ))
            ->add('age', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Age passager'
                ]
            ))
            ->add('classe', ChoiceType::class, [
                'choices' => [
                    'Economy' => 'Economy',
                    'First' => 'First',
                    'Business' => 'Business',
                ]
            ])
            ->add('vol', ChoiceType::class, [
                'choices' => [
                    'Aller-Retour' => 'Aller-Retour',
                    'Aller-Simple' => 'Aller-Simple',
                    'Multi-Segments' => 'Multi-Segments',
                ],
            ])
            ->add('subject', TextareaType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Commentaire'
                ]
            ))
            ->getForm();
        if ($request->isMethod('POST') && $request->isXmlHttpRequest()) {

            try {
                parse_str($request->request->get('form'), $form);
                $data = $form['form'];

                $body = $this->renderView('FrontCommun/formulaire_mail_vol.html.twig', array(
                    'nom' => $data['nom'],
                    'depart' => $data['depart'],
                    'email' => $data['email'],
                    'datedepart' => $data['datedepart'],
                    'datearrive' => $data['datearrive'],
                    'tel' => $data['tel'],
                    'classe' => $data['classe'],
                    'vol' => $data['vol'],
                    'company' => $data['company'],
                    'arrive' => $data['arrive'],
                    'ages' => $data['age'],
                    'passagers' => $data['passager'],
                    'subject' => $data['subject'],
                ));
                $params = array(
                    'email' => $data['email'],
                    'subject' => $data['subject'],
                    'body' => $body,

                );
                $result = $WSCMS->SendMailLibre($params);
                $params['mailToClient'] = true;
                $result = $WSCMS->SendMailLibre($params);


            } catch (\Exception $e) {
                $msg = '<span style="color:red">' . $e->getMessage() . '</span>';
                return new Response($msg);
            }

            if ($result != 0) {
                $msg = "<span style='color:green'>Votre message a été Envoyé avec succès !</span>";
            } else {
                $msg = '<span style="color:red">Echèc d\'envoi</span>';
            }
            return new Response($msg);
        }
        $configAffichage = array();
        if (!is_null($WSCMS->ConfigFrontOffice()))
            $configAffichage = $WSCMS->ConfigFrontOffice()['ConfigFrontOffice'];
        return $this->render($this->service->checkCustomTemplate('demande_billetterie.html.twig'), array(
            'form' => $form->createView(),
            'configAffichage' => $configAffichage,
        ));
    }


    /**
     * @Route("/maritime", name="maritime")
     */
    public function maritime(Request $request, GeneraleExtension $generaleExtension, WSCMS $WSCMS): Response
    {
        $form = $this->createFormBuilder()
            ->add('nomPrenom', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Nom & Prénom'
                ]
            ))
            ->add('gsm', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'GSM'
                ]
            ))
            ->add('email', EmailType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Email'
                ]
            ))
            ->add('cin', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'CIN'
                ]
            ))
            ->add('typeVoyage', ChoiceType::class, [
                    'choices' => [
                        1 => "Aller-Retour",
                        2 => "Aller-Simple",
                        3 => "Retour-Differt",
                    ]
                ]
            )
            ->add('typeReservation', ChoiceType::class, [
                    'required' => true,
                    'choices' => [

                        1 => 'Emission',
                        //2 => 'Annulation',
                        3 => 'Remboursement',
                        4 => 'Modification',
                    ]
                ]
            )
            ->add('cabine', ChoiceType::class, [
                    'choices' => [
                        1 => "Fauteuil",
                        2 => "Cabine-Exterieur",
                        3 => "Cabine-Interieur",
                        4 => "Couchette Int",
                        5 => "Cab. Single Int",
                        6 => "Cab. Double Int",
                        7 => "Cab. Triple Int",
                        8 => "Cab. Quad Int",
                        9 => "Couchette Ext",
                        10 => "Cab. Single EXT",
                        11 => "Cab. Double Ext",
                        12 => "Cab. Triple Ext",
                        13 => "Cab. Quad Ext",
                        14 => "Cab Accès animaux int/ Ext",
                        15 => "Suite single",
                        16 => "Suite matrimoniale",
                        17 => "Suite familiale",
                        18 => "Suite présidentielle"

                    ]
                ]
            )
            ->add('passagers', ChoiceType::class, [
                    'choices' => [
                        1 => "Résident",
                        2 => "Non-Résident",
                        3 => "Diplomat",
                        4 => "Etudiant",
                    ]
                ]
            )
            ->add('lieuDepart', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Lieu départ'
                ]
            ))
            ->add('lieuArrivee', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Lieu arrivée'
                ]
            ))
            ->add('dateDepart', DateType::class, array(
                'widget' => 'single_text',
                'format' => 'yyyy-MM-dd',
            ))
            ->add('commentaire', TextareaType::class, array('required' => false));
        $form = $form->getForm();
        if ($request->isMethod('POST') && $request->isXmlHttpRequest()) {

            try {
                parse_str($request->request->get('form'), $form);
                $data = $form['form'];

                /* dd($data);*/
                $body = $this->renderView('FrontCommun/formulaire_mail_body.html.twig', array(
                    'nom' => $data['nomPrenom'],
                    'depart' => $data['lieuDepart'],
                    'arrivee' => $data['lieuArrivee'],
                    'email' => $data['email'],
                    'datedepart' => $data['dateDepart'],
                    'tel' => $data['gsm'],
                    'passagers' => $data['passagers'],
                    'cabine' => $data['cabine'],
                    'typeVoyage' => $data['typeVoyage'],
                    'cin' => $data['cin'],
                    'typeReservation' => $data['typeReservation'],
                    'subject' => $data['commentaire'],
                ));
                $params = array(
                    'email' => $data['email'],
                    'subject' => $data['commentaire'],
                    'body' => $body,
                );
                $result = $WSCMS->SendMailLibre($params);
                $params['mailToClient'] = true;
                $result = $WSCMS->SendMailLibre($params);

            } catch (\Exception $e) {
                $msg = '<span style="color:red">' . $e->getMessage() . '</span>';
                return new Response($msg);
            }

            if ($result != 0) {
                $msg = "<span style='color:green'>Votre message a été Envoyé avec succès !</span>";
            } else {
                $msg = '<span style="color:red">Echèc d\'envoi</span>';
            }
            return new Response($msg);
        }
        $configAffichage = array();
        if (!is_null($WSCMS->ConfigFrontOffice()))
            $configAffichage = $WSCMS->ConfigFrontOffice()['ConfigFrontOffice'];
        return $this->render($this->service->checkCustomTemplate('demande_maritime.html.twig'), array(
            'form' => $form->createView(),
            'configAffichage' => $configAffichage,
        ));
    }

    /**
     * @Route("/location-bus", name="location_bus")
     */
    public function locationBus(Request $request, GeneraleExtension $generaleExtension, WSCMS $WSCMS): Response
    {
        $form = $this->createFormBuilder()
            ->add('titre', ChoiceType::class, [
                    'choices' => [
                        "Mr" => "Mr",
                        "Mme" => "Mme",
                        "Mlle" => "Mlle",
                    ]
                ]
            )
            ->add('nomPrenom', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Nom & Prénom'
                ]
            ))
            ->add('age', TextType::class, array(
                'required' => false,
                'attr' => [
                    'placeholder' => 'Age'
                ]
            ))
            ->add('tel', TextType::class, array(
                'required' => false,
                'attr' => [
                    'placeholder' => 'téléphone'
                ]
            ))
            ->add('email', EmailType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Email'
                ]
            ))
            ->add('adresse', TextType::class, array(
                'required' => false,
                'attr' => [
                    'placeholder' => 'adresse'
                ]
            ))
            ->add('ville', TextType::class, array(
                'required' => false,
                'attr' => [
                    'placeholder' => 'ville'
                ]
            ))
            ->add('codePostal', TextType::class, array(
                'required' => false,
                'attr' => [
                    'placeholder' => 'Code Postal'
                ]
            ))
            ->add('typeBus', ChoiceType::class, [
                    'choices' => [
                        "Grand bus" => "Grand bus",
                        "Mini bus" => "Mini bus",

                    ]
                ]
            )
            ->add('destination', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Destination'
                ]
            ))
            ->add('nbrPersonne', TextType::class, array(
                'required' => false,
                'attr' => [
                    'placeholder' => 'Nombre de personnes'
                ]
            ))
            ->add('depart', ChoiceType::class, array(
                'required' => TRUE,
                'choices' => [
                    "Aeroport djerba" => "Aéroport djerba",
                    "Aeroport enfidha" => "Aéroport enfidha",
                    "Aeroport monastir" => "Aéroport monastir",
                    "Aeroport tunis carthage" => "Aéroport tunis carthage",
                    "Djerba" => "Djerba",
                    "Hammmamet" => "Hammmamet",
                    "Nabeul" => "Nabeul",
                    "Sousse" => "Sousse",
                    "Tozeur" => "Tozeur",
                    "Tunis" => "Tunis",

                ]
            ))
            ->add('retour', ChoiceType::class, array(
                'required' => TRUE,
                'choices' => [
                    "Aeroport djerba" => "Aéroport djerba",
                    "Aeroport enfidha" => "Aéroport enfidha",
                    "Aeroport monastir" => "Aéroport monastir",
                    "Aeroport tunis carthage" => "Aéroport tunis carthage",
                    "Djerba" => "Djerba",
                    "Hammmamet" => "Hammmamet",
                    "Nabeul" => "Nabeul",
                    "Sousse" => "Sousse",
                    "Tozeur" => "Tozeur",
                    "Tunis" => "Tunis",

                ]
            ))
            ->add('dateDepart', DateType::class, array(
                'widget' => 'single_text',
                'format' => 'yyyy-MM-dd',
                'required' => TRUE,
            ))
            ->add('dateRetour', DateType::class, array(
                'widget' => 'single_text',
                'format' => 'yyyy-MM-dd',
                'required' => TRUE,
            ))
            ->add('heureDepart', TimeType::class, array(
                'input' => 'datetime',
                'widget' => 'choice',
                'required' => TRUE,
            ))
            ->add('heureRetour', TimeType::class, array(
                'input' => 'datetime',
                'widget' => 'choice',
                'required' => TRUE,
            ))
            ->add('commentaire', TextareaType::class, array('required' => true));
        $form = $form->getForm();
        if ($request->isMethod('POST') && $request->isXmlHttpRequest()) {

            try {
                parse_str($request->request->get('form'), $form);
                $data = $form['form'];

                /* dd($data);*/
                $body = $this->renderView('FrontCommun/formulaire_mail_body.html.twig', array(
                    'nom' => $data['nomPrenom'],
                    'titre' => $data['titre'],
                    'age' => $data['age'],
                    'adresse' => $data['adresse'],
                    'ville' => $data['ville'],
                    'codePostal' => $data['codePostal'],
                    'tel' => $data['tel'],
                    'email' => $data['email'],
                    'typeBus' => $data['typeBus'],
                    'destination' => $data['destination'],
                    'nbrPersonne' => $data['nbrPersonne'],
                    'depart' => $data['depart'],
                    'retour' => $data['retour'],
                    'datedepart' => $data['dateDepart'],
                    'dateRetour' => $data['dateRetour'],
                    'heureDepart' => $data['heureDepart'],
                    'heureRetour' => $data['heureRetour'],
                    'subject' => $data['commentaire'],
                ));
                $params = array(
                    'email' => $data['email'],
                    'subject' => $data['commentaire'],
                    'body' => $body,
                );
                $result = $WSCMS->SendMailLibre($params);
                $params['mailToClient'] = true;
                $result = $WSCMS->SendMailLibre($params);

            } catch (\Exception $e) {
                $msg = '<span style="color:red">' . $e->getMessage() . '</span>';
                return new Response($msg);
            }

            if ($result != 0) {
                $msg = "<span style='color:green'>Votre message a été Envoyé avec succès !</span>";
            } else {
                $msg = '<span style="color:red">Echèc d\'envoi</span>';
            }
            return new Response($msg);
        }
        $configAffichage = array();
        if (!is_null($WSCMS->ConfigFrontOffice()))
            $configAffichage = $WSCMS->ConfigFrontOffice()['ConfigFrontOffice'];
        return $this->render($this->service->checkCustomTemplate('demande_location_bus.html.twig'), array(
            'form' => $form->createView(),
            'configAffichage' => $configAffichage,
        ));
    }

    /**
     * @Route("/location-voiture", name="location_voiture")
     */
    public function locationVoiture(Request $request, GeneraleExtension $generaleExtension, WSCMS $WSCMS): Response
    {
        $form = $this->createFormBuilder()
            ->add('titre', ChoiceType::class, [
                    'choices' => [
                        "Mr" => "Mr",
                        "Mme" => "Mme",
                        "Mlle" => "Mlle",
                    ]
                ]
            )
            ->add('nomPrenom', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Nom & Prénom'
                ]
            ))
            ->add('age', TextType::class, array(
                'required' => false,
                'attr' => [
                    'placeholder' => 'Age'
                ]
            ))
            ->add('tel', TextType::class, array(
                'required' => false,
                'attr' => [
                    'placeholder' => 'téléphone'
                ]
            ))
            ->add('email', EmailType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Email'
                ]
            ))
            ->add('adresse', TextType::class, array(
                'required' => false,
                'attr' => [
                    'placeholder' => 'adresse'
                ]
            ))
            ->add('ville', TextType::class, array(
                'required' => false,
                'attr' => [
                    'placeholder' => 'ville'
                ]
            ))
            ->add('codePostal', TextType::class, array(
                'required' => false,
                'attr' => [
                    'placeholder' => 'Code Postal'
                ]
            ))
            ->add('typeVoiture', ChoiceType::class, [
                    'choices' => [
                        "Jamp" => "Jamp",
                        "4 * 4" => "4 * 4",

                    ]
                ]
            )
            ->add('destination', TextType::class, array(
                'required' => TRUE,
                'attr' => [
                    'placeholder' => 'Destination'
                ]
            ))
            ->add('nbrPersonne', TextType::class, array(
                'required' => false,
                'attr' => [
                    'placeholder' => 'Nombre de personnes'
                ]
            ))
            ->add('depart', ChoiceType::class, array(
                'required' => TRUE,
                'choices' => [
                    "Aeroport djerba" => "Aéroport djerba",
                    "Aeroport enfidha" => "Aéroport enfidha",
                    "Aeroport monastir" => "Aéroport monastir",
                    "Aeroport tunis carthage" => "Aéroport tunis carthage",
                    "Djerba" => "Djerba",
                    "Hammmamet" => "Hammmamet",
                    "Nabeul" => "Nabeul",
                    "Sousse" => "Sousse",
                    "Tozeur" => "Tozeur",
                    "Tunis" => "Tunis",

                ]
            ))
            ->add('retour', ChoiceType::class, array(
                'required' => TRUE,
                'choices' => [
                    "Aeroport djerba" => "Aéroport djerba",
                    "Aeroport enfidha" => "Aéroport enfidha",
                    "Aeroport monastir" => "Aéroport monastir",
                    "Aeroport tunis carthage" => "Aéroport tunis carthage",
                    "Djerba" => "Djerba",
                    "Hammmamet" => "Hammmamet",
                    "Nabeul" => "Nabeul",
                    "Sousse" => "Sousse",
                    "Tozeur" => "Tozeur",
                    "Tunis" => "Tunis",

                ]
            ))
            ->add('dateDepart', DateType::class, array(
                'widget' => 'single_text',
                'format' => 'yyyy-MM-dd',
                'required' => TRUE,
            ))
            ->add('dateRetour', DateType::class, array(
                'widget' => 'single_text',
                'format' => 'yyyy-MM-dd',
                'required' => TRUE,
            ))
            ->add('heureDepart', TimeType::class, array(
                'input' => 'datetime',
                'widget' => 'choice',
                'required' => TRUE,
            ))
            ->add('heureRetour', TimeType::class, array(
                'input' => 'datetime',
                'widget' => 'choice',
                'required' => TRUE,
            ))
            ->add('commentaire', TextareaType::class, array('required' => true));
        $form = $form->getForm();
        if ($request->isMethod('POST') && $request->isXmlHttpRequest()) {

            try {
                parse_str($request->request->get('form'), $form);
                $data = $form['form'];

                /* dd($data);*/
                $body = $this->renderView('FrontCommun/formulaire_mail_body.html.twig', array(
                    'nom' => $data['nomPrenom'],
                    'titre' => $data['titre'],
                    'age' => $data['age'],
                    'adresse' => $data['adresse'],
                    'ville' => $data['ville'],
                    'codePostal' => $data['codePostal'],
                    'tel' => $data['tel'],
                    'email' => $data['email'],
                    'typeVoiture' => $data['typeVoiture'],
                    'destination' => $data['destination'],
                    'nbrPersonne' => $data['nbrPersonne'],
                    'depart' => $data['depart'],
                    'retour' => $data['retour'],
                    'datedepart' => $data['dateDepart'],
                    'dateRetour' => $data['dateRetour'],
                    'heureDepart' => $data['heureDepart'],
                    'heureRetour' => $data['heureRetour'],
                    'subject' => $data['commentaire'],
                ));
                $params = array(
                    'email' => $data['email'],
                    'subject' => $data['commentaire'],
                    'body' => $body,
                );
                $result = $WSCMS->SendMailLibre($params);
                $params['mailToClient'] = true;
                $result = $WSCMS->SendMailLibre($params);

            } catch (\Exception $e) {
                $msg = '<span style="color:red">' . $e->getMessage() . '</span>';
                return new Response($msg);
            }

            if ($result != 0) {
                $msg = "<span style='color:green'>Votre message a été Envoyé avec succès !</span>";
            } else {
                $msg = '<span style="color:red">Echèc d\'envoi</span>';
            }
            return new Response($msg);
        }
        $configAffichage = array();
        if (!is_null($WSCMS->ConfigFrontOffice()))
            $configAffichage = $WSCMS->ConfigFrontOffice()['ConfigFrontOffice'];
        return $this->render($this->service->checkCustomTemplate('demande_location_voiture.html.twig'), array(
            'form' => $form->createView(),
            'configAffichage' => $configAffichage,
        ));
    }


    /**
     * @Route("/newsletter", name="newsletter")
     */
    public function newsletter(WSCMS $WSCMS): Response
    {
        $WSCMS->NewsLetter(['email' => $_POST['email']]);
        return new Response(1);
    }

    /**
     * @Route ("/gallery", name="gallery")
     */
    public function gallery(WSCMS $WSCMS): Response
    {
        $gallery = $WSCMS->Gallery()['Gallery'];


        return $this->render($this->service->checkCustomTemplate('gallery.html.twig'), [

            'gallery' => $gallery
        ]);
    }

    /**
     * @Route("/admin", name="admin")
     */
    public function admin()
    {
        return $this->redirect("{$_SERVER[$this->get('session')->get('DOMAINE_BACK', "DOMAINE_BACK")]}/admin");
    }

    /**
     * @Route("/reset-cache-webservices/{name}", defaults={"name"="all"})
     */
    public function resetCacheWebServices($name): Response
    {
        return $this->redirectToRoute('reset_cache_webservices', ['name' => $name]);
    }


    /**
     * @Route ("/agences-liste", name="agences_liste")
     */
    public function agencesListe()
    {
        return $this->render($this->service->checkCustomTemplate('agence/agences-liste.html.twig'));
    }

    /**
     * @Route ("/home_aerien", name="home_aerien")
     */
    public function home_aerien(WSCMS $WSCMS, Request $request, WSAerien $WSAerien): Response
    {
        $classes = $WSAerien->Classe();
        $classe = $request->get('classe');

        return $this->render($this->service->checkCustomTemplate('Aerien/home_aerien.html.twig'), [
            'lieuDepart' => $request->get('lieu_depart'),
            'dateDebutFin' => $request->get('date_debut_fin'),
            'dateDebut' => null,
            'dateFin' => null,
            'classes' => $classes,
            'classe' => $classe
        ]);
    }

}