<?php

namespace App\Controller\Generale;

use App\Service\Generale;
use App\Service\WSCMS;
use App\Service\WSEspaceAffilie;
use App\Service\WSSejourHotel;
use App\Twig\Extension\GeneraleExtension;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Constraints\Choice;
use Symfony\Component\Yaml\Yaml;

class IndexController extends AbstractController
{
    public function __construct(Generale $service)
    {
        $this->service = $service;
    }

    /**
     * @Route("/", name="accueil")
     */
    public function accueil(WSCMS $WSCMS, WSSejourHotel $hotel, WSEspaceAffilie $affilie, Request $request): Response
    {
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


        return $this->render($this->service->checkCustomTemplate('accueil.html.twig'), [
            'elements' => $WSCMS->Element()['Elements'],
            'sliders' => $WSCMS->Slider()['Sliders'],
            'hotels' => $hotel->PackTopVente()['PackTopVente'],
            'hotelsRecommandes' => $hotel->PackBonPlan()['PackBonPlan'],

        ]);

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
     * @Route("/maintenance-site", name="maintenance_site")
     */
    public function maintenanceSite(Request $request, Session $session)
    {
        if ($request->get('password') == 'adminoctasoft') {
            $session->set('password', 'adminoctasoft');
            return $this->redirectToRoute('maintenance_site');
        }

        $checked = false;
        $ips = '';
        $dateF = null;
        if (file_exists('cache-webservices/site-en-maintenance.php')) {
            $checked = true;
            $result = include 'cache-webservices/site-en-maintenance.php';
            $ips = implode(';', $result['ips']);
            $dateF = $result['dateFin'];
        }
        $form = $this->createFormBuilder()
            ->add('maintenance', CheckboxType::class, ['label' => 'Site en maintenance', 'required' => false, 'data' => $checked])
            ->add('ips', TextType::class, ['required' => false, 'data' => $ips, 'attr' => ['placeholder' => 'exp:127.255.255.1;127.255.255.2']])
            ->add('dateFin', DateTimeType::class, ['required' => false, 'widget' => 'single_text', 'format' => DateTimeType::HTML5_FORMAT, 'data' => $dateF])
            ->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            if ($data['maintenance']) {
                $array = ['ips' => explode(';', $data['ips']), 'dateFin' => $data['dateFin']];
                file_put_contents('cache-webservices/site-en-maintenance.php', '<?php return ' . var_export($array, true) . ';');
            } elseif (file_exists('cache-webservices/site-en-maintenance.php')) unlink('cache-webservices/site-en-maintenance.php');
            $this->addFlash('success', "Opération terminé avec succès");
            return $this->redirectToRoute('maintenance_site');
        }

        return $this->render('maintenance_site.html.twig', ['form' => $form->createView(), 'ip' => $request->getClientIp()]);
    }


    /**
     * @Route("/admin", name="admin")
     */
    public function admin()
    {
        return $this->redirect("{$_SERVER['DOMAINE_BACK']}/admin");
    }

    /**
     * @Route("/change-devise/{code}", name="change_devise")
     */
    public function changeDevise($code, WSCMS $WSCMS, SessionInterface $session): Response
    {
        $devises = array_column($WSCMS->Devise()['Devises'], null, 'code');
        $session->set('devise', $devises[$code]);
        return $this->redirect($_SERVER['HTTP_REFERER']);
    }

    /**
     * @Route("/config-traduction/{langues}", name="config_traduction")
     */
    public function configTraduction($langues, Request $request)// php bin/console translation:update --domain=messages --format=yaml all --force
    {
        $traductions = json_decode($request->getContent(), true);
        if ($traductions) {
            try {
                $data = array_slice($traductions, 1);
                $mots = array_column($data, 0);
                foreach (explode(",", $langues) as $i=>$langue)
                    file_put_contents($this->getParameter('kernel.project_dir') . "/translations/messages+intl-icu.$langue.yaml", Yaml::dump(array_combine($mots, array_column($data, $i + 1))));
                file_put_contents($this->getParameter('kernel.project_dir') . "/translations/messages+intl-icu.$langue.yaml", Yaml::dump(array_combine($mots, $mots)));
//                    $trd = array();
//                    foreach ($traductions as $traduction) {
//                        $k = "Traduction " . strtoupper($langue);
//                        $trd[$traduction["Mots"]] = $traduction[$k];
//                    }
//                    file_put_contents($this->getParameter('kernel.project_dir') . "/translations/messages+intl-icu.$langue.yaml", Yaml::dump($trd));
//                }

                do {
                    $result = shell_exec("rm -rf ../var/cache/prod");
                } while ($result != "");

                do {
                    $result = shell_exec("rm -rf ../var/cache/dev");
                } while ($result != "");

                return new JsonResponse(['status' => 1, 'error' => '']);
            } catch (\Exception $exception) {
                return new JsonResponse(['status' => 0, 'error' => $exception->getMessage() . " - File: " . $exception->getFile() . " - Line: " . $exception->getLine()]);
            }

        }

        $allTranslations = [];
        $translation = [];
        foreach (explode(",", $langues) as $langue) {
            $allTranslations[$langue] = array();
            if (file_exists($this->getParameter('kernel.project_dir') . "/translations/messages+intl-icu.$langue.yaml"))
                $allTranslations[$langue] = Yaml::parse(file_get_contents($this->getParameter('kernel.project_dir') . "/translations/messages+intl-icu.$langue.yaml"));
        }

        if (file_exists($this->getParameter('kernel.project_dir') . "/translations/messages+intl-icu.all.yaml"))
            $translation = Yaml::parse(file_get_contents($this->getParameter('kernel.project_dir') . "/translations/messages+intl-icu.all.yaml"));
        return new JsonResponse([
            'translation' => $translation,
            'allTranslations' => $allTranslations
        ]);
    }

    /**
     * @Route("/change-langue/{langue}", name="change_langue")
     */
    public function changeLangue($langue, SessionInterface $session)
    {
        $session->set('langue-translat', $langue);
        return $this->redirect(isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '/');
    }

    /**
     * @Route ("/comming-soon", name="comming_soon")
     */
    public function coomingSoon()
    {
        return $this->render($this->service->checkCustomTemplate('comming-soon.html.twig'));
    }

    private $key_crypt = '$octa|soft@os#travel';

    /**
     * @Route("/script")
     */
    public function script(WSCMS $WSCMS): Response
    {
        if (isset($_GET['domaine-back']))
            return new Response($_SERVER['DOMAINE_BACK']);

        return new Response(1);
    }

    /**
     * @Route("/check-cache-webservices",name="check_cache_webservices")
     */
    public function checkCacheWebservices(): Response
    {
        return new JsonResponse([
            'folder-existe' => is_dir('cache-webservices'),
            'right-access' => substr(sprintf('%o', fileperms('cache-webservices')), -3) == '777',
            'fileperms' => substr(sprintf('%o', fileperms('cache-webservices')), -3),
            'realpath' => realpath('cache-webservices')
        ]);
    }

    /**
     * @Route("/reset-cache-webservices/{name}", name="reset_cache_webservices", defaults={"name"="all"})
     */
    public function resetCacheWebServices($name): Response
    {
        if ($name == "all")
            shell_exec("rm -rf cache-webservices/*.json");
        else
            shell_exec("rm -rf cache-webservices/{$name}_*.json");

        return new Response("Operation successfully completed");
    }

    /**
     * @Route ("/create-file-condition-vente/{produit}", defaults={"produit"="all"})
     */
    public function conditionVente($produit, WSCMS $WSCMS): Response
    {
        if (!is_dir('ConditionVente'))
            mkdir('ConditionVente', 777);
        $projectDir = $this->getParameter('kernel.project_dir');
        if (!is_null($produit) && $produit != "all") {
            file_put_contents($projectDir . "/public/ConditionVente/condition_$produit.html", $WSCMS->ConditionVente(['produit' => $produit])['ConditionVente']["texte"]);
            return new Response("Operation successfully completed");
        }

        return new Response("erreur");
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

        $form = $this->createFormBuilder()
            ->add('email', EmailType::class, array('required' => TRUE))
            ->add('nom', TextType::class, array('required' => TRUE))
            ->add('gsm', TextType::class, array('required' => false))
            ->add('objet', ChoiceType::class, ['choices' => ['Demande information' => 'information', 'Reclamation' => 'reclamation',],])
            ->add('piecejoint', FileType::class, array('required' => false))
            ->add('message', TextareaType::class, array('required' => TRUE))
            ->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $data = $form->getData();

                $body = $this->renderView($this->service->checkCustomTemplate('contact_mail_body.html.twig'), array(
                    'nom' => $data['nom'],
                    'gsm' => $data['gsm'],
                    'message' => $data['message'],
                    'objet' => $data['objet'],
                    'email' => $data['email'],
                ));
                $params = array(
                    'email' => $data['email'],
                    'subject' => $data['message'],
                    'body' => $body
                );
                $file = $data['piecejoint'];
                if ($file) {
                    $projectRoot = $this->getParameter('kernel.project_dir') . '/public';
                    $file->move("$projectRoot/uploads", $file->getClientOriginalName());
                    $params['attach'] = realpath("uploads/{$file->getClientOriginalName()}");
                }

                $result = $WSCMS->SendMailLibre($params);

            } catch (\Exception $e) {
                $msg = '<span style="color:red">' . $e->getMessage() . '</span>';
                return new Response($msg);
            }
            if ($result != 0)
                $msg = "<span style='color:green;font-size: 14px;'>Votre message a été Envoyé avec succès !</span>";
            else
                $msg = '<span style="color:red;font-size: 14px;">Echèc d\'envoi</span>';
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
     * @Route("/landing-page/{slug}",  name="landing_page")
     */
    public function landingPage($slug, WSSejourHotel $hotel): Response
    {
        $banner = "{$_SERVER['DOMAINE_BACK']}/file_manager/source/landing.webp";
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
                if ($hotel['firstCheckIn'] and new\DateTime($hotel['firstCheckIn']) >= new\DateTime())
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
     * @Route("/vol", name="vol")
     */
    public function vol(Request $request, GeneraleExtension $generaleExtension, WSCMS $WSCMS): Response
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
                ],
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
     * @Route(" /redirect-dev-route", name="redirect_dev_route")
     */
    public function redirectDevRouteAction()
    {
        $HTTP_HOST = $_SERVER['HTTP_HOST'];
        $HTTP_REFERER = $_SERVER['HTTP_REFERER'];
        if (strpos($HTTP_REFERER, "index_dev.php/")) $HTTP_REFERER = str_replace('/index_dev.php', '', $HTTP_REFERER); else
            $HTTP_REFERER = str_replace($HTTP_HOST, $HTTP_HOST . '/index_dev.php', $HTTP_REFERER);
        return $this->redirect($HTTP_REFERER);
    }
}