<?php

namespace App\Controller\Generale;

use App\Service\Generale;
use App\Service\WSCMS;
use App\Service\WSEspaceAffilie;
use App\Service\WSSejourHotel;
use App\Twig\Extension\GeneraleExtension;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Constraints\Choice;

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

        $voyage = array();
        $circuit = array();

        $groupeCategories = $WSCMS->Element()['Elements'];
        $motGroupe = "voyage";
        $motCategorie = 'voyage';

        $groupeCategoriesV = current(array_filter($groupeCategories, function ($item) use ($motGroupe) {
            $voyage = array();
            if (isset($item))
                return in_array($motGroupe, $item);
            else return in_array($voyage);
        }));

        if ($groupeCategoriesV == true)
            $voyage = current(array_filter($groupeCategoriesV['categories'], function ($item) use ($motCategorie) {
                $voyage = array();
                if (isset($item))
                    return in_array($motCategorie, $item);
                else return in_array($voyage);
            }));


        /**************************************************/
        $motGroupe2 = "circuits";
        $motCategorie2 = 'circuits';

        $groupeCategoriesC = current(array_filter($groupeCategories, function ($item) use ($motGroupe2) {
            $circuit = array();
            if (isset($item))
                return in_array($motGroupe2, $item);
            else return in_array($circuit);
        }));

        if ($groupeCategoriesC == true)
            $circuit = current(array_filter($groupeCategoriesC['categories'], function ($item) use ($motCategorie2) {
                $circuit = array();
                if (isset($item))
                    return in_array($motCategorie2, $item);
                else return in_array($circuit);
            }));

        return $this->render($this->service->checkCustomTemplate('accueil.html.twig'), [
            'elements' => $WSCMS->Element()['Elements'],
            'sliders' => $WSCMS->Slider()['Sliders'],
            'hotels' => $hotel->PackTopVente()['PackTopVente'],
            'hotelsRecommandes' => $hotel->PackBonPlan()['PackBonPlan'],
            'voyage' => $voyage,
            'circuit' => $circuit
        ]);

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
     * @Route("/change-langue/{langue}", name="change_langue")
     */
    public function changeLangue($langue, SessionInterface $session)
    {
        $session->set('langue-translat', $langue);
        return $this->redirect($_SERVER['HTTP_REFERER']);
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
        $WSCMS->SendMailLibre([
            'email'=>'mohamedalihedhli@gmail.com',
            'subject'=>'subject test',
            'body'=>'body test'
        ]);
        return new Response(1);
    }

    /**
     * @Route("/check-cache-webservices")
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
     * @Route("/reset-cache-webservices/{name}", defaults={"name"="all"})
     */
    public function resetCacheWebServices($name): Response
    {
        if ($name == "all") {
            shell_exec("rm -rf cache-webservices/*.json");
            return new Response("Operation successfully completed");
        }

        if (file_exists("cache-webservices/{$name}.json")) {
            unlink("cache-webservices/{$name}.json");
            return new Response("Operation successfully completed");
        }

        return new Response("File not found");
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
        $articlesDesktop = current($articles['desktop']);
        $articlesMobile = current($articles['mobile']);
        $element['desktop'] = current(array_filter($articlesDesktop['elements'], function ($item) use ($slug) {

            return in_array($slug, $item);
        }));

        $element['mobile'] = current(array_filter($articlesMobile['elements'], function ($item) use ($slug) {

            return in_array($slug, $item);
        }));


        if (!$element) {
            throw $this->createNotFoundException('Article non trouvé');
        }


        return $this->render($this->service->checkCustomTemplate('articles/article.html.twig'), ['articleDesktop' => $element['desktop'], 'articleMobile' => $element['mobile']]);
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
            ->add('message', TextareaType::class, array('required' => TRUE));
        $form = $form->getForm();
        if ($request->isMethod('POST') && $request->isXmlHttpRequest()) {
            try {
                parse_str($request->request->get('form'), $form);
                $data = $form['form'];

                $body = $this->renderView($this->service->checkCustomTemplate('contact_mail_body.html.twig'), array(
                    'nom' => $data['nom'],
                    'gsm' => $data['gsm'],
                    'message' => $data['message'],
                    'email' => $data['email'],
                ));
                $params=array(
                    $data['email'],
                    $data['message'],
                    $body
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

        return $this->render($this->service->checkCustomTemplate('contact.html.twig'), array(
            'infoAgence' => $infoAgence,
            'form' => $form->createView(),

        ));
    }


    /**
     * @Route("/landing-page/{slug}",  name="landing_page")
     */
    public function landingPage($slug, WSSejourHotel $hotel): Response
    {
        if (strpos($slug, '-pack-bon-plan') !== false) {
            $hotels = array_column($hotel->PackBonPlan()['PackBonPlan'], null, 'categorieId')[explode('-', $slug)[0]]['element'];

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
                    'source' => $hotel['hotel']['source'],

                ];
            },
                $hotels);

            $details = $hotels;

        } else {
            $details = $hotel->HotelFlashPromo(['slug' => $slug]);
            /* $flashPromo = array_column($hotel->FlashPromo()['FlashPromo'], null, 'slug')[$slug];*/
        }


        return $this->render($this->service->checkCustomTemplate('SejourHotel/landing-page.html.twig'),
            [
                'details' => $details,
                /*'bannier' => $flashPromo['bannier']*/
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

    public function showvoyage(WSCMS $WSCMS):Response{
        $groupeCategories=$WSCMS->Element()['Elements'];
        $elements=array();
        foreach ($groupeCategories as $groupeCategory){
            if($groupeCategory['groupeCategorie'] =='voyage')
                foreach ($groupeCategory['categories'] as $category) {
                    $elements['titreBloc'] = $groupeCategory['titre'];
                    $elements['description'] = $groupeCategory['description'];
                    $elements['image1'] = $groupeCategory['image1'];
                    if ($category['code'] == 'voyage') {
                        $elements['elements'] = $category['elements'];
                    }
                }
        }
        return $this->render($this->service->checkCustomTemplate('showVoyage.html.twig'),['groupe'=>$elements]);

    }

    public function showcircuits(WSCMS $WSCMS):Response{
        $groupeCategories=$WSCMS->Element()['Elements'];
        $elements=array();
        foreach ($groupeCategories as $groupeCategory){
            if($groupeCategory['groupeCategorie'] =='circuits')
                foreach ($groupeCategory['categories'] as $category) {
                    $elements['titreBloc'] = $groupeCategory['titre'];
                    $elements['description'] = $groupeCategory['description'];
                    $elements['image1'] = $groupeCategory['image1'];
                    if ($category['code'] == 'circuits') {
                        $elements['elements'] = $category['elements'];
                    }
                }

        }

        return $this->render($this->service->checkCustomTemplate('showCircuits.html.twig'),['groupe'=>$elements]);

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
                }


            }
        }
        return $this->render($this->service->checkCustomTemplate('FrontCommun/show-hotels-recommande.html.twig'), ['groupe' => $elements, 'hotels' => $hotel->PackBonPlan()['PackBonPlan']]);

    }

    public function showOmra(WSCMS $WSCMS):Response{
        $groupeCategories=$WSCMS->Element()['Elements'];
        $elements=array();
        foreach ($groupeCategories as $groupeCategory){
            if($groupeCategory['groupeCategorie'] =='Omra')
                foreach ($groupeCategory['categories'] as $category) {
                    $elements['titreBloc'] = $groupeCategory['titre'];
                    $elements['description'] = $groupeCategory['description'];
                    $elements['image1'] = $groupeCategory['image1'];
                    if ($category['code'] == 'Omra') {
                        $elements['elements'] = $category['elements'];
                    }
                }

        }
        return $this->render($this->service->checkCustomTemplate('showOmra.html.twig'),['groupe'=>$elements]);
    }
    public function showHTML(WSCMS $WSCMS):Response{
        $groupeCategories=$WSCMS->Element()['Elements'];
        $motGroupe="HTML";
        $groupeCategories=current(array_filter($groupeCategories,function ($item) use ($motGroupe){
            return in_array($motGroupe,$item);
        }));

        $blocHtml=$WSCMS->BlocHtml()['BlocsHtml']['BlocHtml1'];
        return $this->render($this->service->checkCustomTemplate('showBlocHTML.html.twig'),['blocsHtml'=>$blocHtml]);
    }
    public function showHTML2(WSCMS $WSCMS):Response{
        $groupeCategories=$WSCMS->Element()['Elements'];
        $motGroupe="HTML2";
        $groupeCategories=current(array_filter($groupeCategories,function ($item) use ($motGroupe){
            return in_array($motGroupe,$item);
        }));

        $blocHtml=$WSCMS->BlocHtml()['BlocsHtml']['BlocHtml2'];
        return $this->render($this->service->checkCustomTemplate('showBlocHTML2.html.twig'),['blocsHtml'=>$blocHtml]);
    }
    public function showHTML3(WSCMS $WSCMS):Response{
        $groupeCategories=$WSCMS->Element()['Elements'];
        $motGroupe="HTML3";
        $groupeCategories=current(array_filter($groupeCategories,function ($item) use ($motGroupe){
            return in_array($motGroupe,$item);
        }));

        $blocHtml=$WSCMS->BlocHtml()['BlocsHtml']['BlocHtml3'];
        return $this->render($this->service->checkCustomTemplate('showBlocHTML3.html.twig'),['blocsHtml'=>$blocHtml]);
    }

    /**
     * @Route("/voyage-carte", name="voyage-carte")
     */
    public function voyagecarte(Request $request, GeneraleExtension $generaleExtension, WSCMS $WSCMS): Response
    {
        $form = $this->createFormBuilder()
            ->add('email', EmailType::class, array(
                'required' => TRUE,
                'attr'=>[
                    'placeholder'=>'Entrer votre email'
                ]
                ))
            ->add('nom', TextType::class, array(
                'required' => TRUE,
                'attr'=>[
                    'placeholder'=>'nom & prénom'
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
                'attr'=>[
                    'placeholder'=>'Entrer votre adresse'
                ]
                ))
            ->add('destination', TextType::class, array(
                'required' => TRUE,
                'attr'=>[
                    'placeholder'=>'Entrer votre Destination'
                ]
                ))
            ->add('tel', TextType::class, array(
                'required' => TRUE,
                'attr'=>[
                    'placeholder'=>'Entrer votre Téléphone'
                ]
            ))
            ->add('subject', TextareaType::class, array(
                'required' => TRUE,
                'attr'=>[
                    'placeholder'=>'Commentaire'
                ]
                ));
        $form = $form->getForm();
        if ($request->isMethod('POST') && $request->isXmlHttpRequest()) {

            try {
                parse_str($request->request->get('form'), $form);
                $data = $form['form'];

               /* dd($data);*/
                    $body=$this->renderView('FrontCommun/formulaire_mail_body.html.twig', array(
                    'nom' => $data['nom'],
                    'start' => $data['start'],
    /*                    'avatar' => $data['avatar'],*/
                    'email' => $data['email'],
                    'adresse' => $data['adresse'],
                    'destination' => $data['destination'],
                    'tel' => $data['tel'],
                    'subject' => $data['subject'],
                ));
                $params=array(
                    'email' =>$data['email'],
                    'subject' =>$data['subject'],
                    'body' => $body,
                    'from' => "touffehi.badraddine@gmail.com"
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

        return $this->render($this->service->checkCustomTemplate('FrontCommun/demande_voyage_carte.html.twig'), array(
            'form' => $form->createView(),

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
                'attr'=>[
                    'placeholder'=>'Entrer votre email'
                ]
            ))
            ->add('nom', TextType::class, array(
                'required' => TRUE,
                'attr'=>[
                    'placeholder'=>'nom & prénom'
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
                'attr'=>[
                    'placeholder'=>'Entrer votre adresse'
                ]
            ))
            ->add('tel', TextType::class, array(
                'required' => TRUE,
                'attr'=>[
                    'placeholder'=>'Entrer votre Téléphone'
                ]
            ))
            ->add('subject', TextareaType::class, array(
                'required' => TRUE,
                'attr'=>[
                    'placeholder'=>'Commentaire'
                ]
            ));
        $form = $form->getForm();
        if ($request->isMethod('POST') && $request->isXmlHttpRequest()) {

            try {
                parse_str($request->request->get('form'), $form);
                $data = $form['form'];

                /* dd($data);*/
                $body=$this->renderView('FrontCommun/formulaire_mail_body.html.twig', array(
                    'nom' => $data['nom'],
                    'start' => $data['start'],
                    /*                    'avatar' => $data['avatar'],*/
                    'email' => $data['email'],
                    'adresse' => $data['adresse'],
                    'tel' => $data['tel'],
                    'subject' => $data['subject'],
                ));
                $params=array(
                    'email' =>$data['email'],
                    'subject' =>$data['subject'],
                    'body' => $body,
                    'from' => "touffehi.badraddine@gmail.com"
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

        return $this->render($this->service->checkCustomTemplate('FrontCommun/demande_omra.html.twig'), array(
            'form' => $form->createView(),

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
                'attr'=>[
                    'placeholder'=>'Entrer votre email'
                ]
            ))
            ->add('nom', TextType::class, array(
                'required' => TRUE,
                'attr'=>[
                    'placeholder'=>'nom & prénom'
                ]
            ))->add('depart', TextType::class, array(
                'required' => TRUE,
                'attr'=>[
                    'placeholder'=>'ville départ'
                ]
            ))
            ->add('datedepart', DateType::class, array(
                'required' => TRUE,
                'format' => 'yyyy-MM-dd',
                'widget' => 'single_text',
            )) ->add('datearrive', DateType::class, array(
                'required' => TRUE,
                'format' => 'yyyy-MM-dd',
                'widget' => 'single_text',
            ))
            ->add('cin', TextType::class, array(
                'required' => TRUE,
                'attr'=>[
                    'placeholder'=>'Entrer votre cin'
                ]
            ))
            ->add('arrive', TextType::class, array(
                'required' => TRUE,
                'attr'=>[
                    'placeholder'=>'ville arrivée'
                ]
            ))
            ->add('tel', TextType::class, array(
                'required' => TRUE,
                'attr'=>[
                    'placeholder'=>'Entrer votre Téléphone'
                ]
            ))
            ->add('company', TextType::class, array(
                'required' => TRUE,
                'attr'=>[
                    'placeholder'=>'Compagnie souhaitée'
                ]
            ))
            ->add('passager', TextType::class, array(
                'required' => TRUE,
                'attr'=>[
                    'placeholder'=>'Nom passager'
                ]
            ))
            ->add('age', TextType::class, array(
                'required' => TRUE,
                'attr'=>[
                    'placeholder'=>'Age passager'
                ]
            ))
            ->add('passport', TextType::class, array(
                'required' => TRUE,
                'attr'=>[
                    'placeholder'=>' passport'
                ]
            ))
            ->add('classe', ChoiceType::class,[
                'choices' => [
                    'Economy' => null,
                    'First' => true,
                    'Business' => false,
                ],
            ] )
            ->add('vol', ChoiceType::class,[
                'choices' => [
                    'Aller-Retour' => null,
                    'Aller-Simple' => true,
                    'Multi-Segments' => false,
                ],
            ] )
            ->add('subject', TextareaType::class, array(
                'required' => TRUE,
                'attr'=>[
                    'placeholder'=>'Commentaire'
                ]
            ));
        $form = $form->getForm();
        if ($request->isMethod('POST') && $request->isXmlHttpRequest()) {

            try {
                parse_str($request->request->get('form'), $form);
                $data = $form['form'];

                /* dd($data);*/
                $body=$this->renderView('FrontCommun/formulaire_mail_body.html.twig', array(
                    'nom' => $data['nom'],
                    'depart' => $data['depart'],
                    'email' => $data['email'],
                    'datedepart' => $data['datedepart'],
                    'datearrive' => $data['datearrive'],
                    'tel' => $data['tel'],
                    'classe' => $data['classe'],
                    'vol' => $data['vol'],
                    'company' => $data['company'],
                    'cin' => $data['cin'],
                    'arrive' => $data['arrive'],
                    'passport' => $data['passport'],
                    'age' => $data['age'],
                    'passager' => $data['passager'],
                    'subject' => $data['subject'],
                ));
                $params=array(
                    'email' =>$data['email'],
                    'subject' =>$data['subject'],
                    'body' => $body,
                    'from' => "touffehi.badraddine@gmail.com"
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

        return $this->render($this->service->checkCustomTemplate('FrontCommun/demande_billetterie.html.twig'), array(
            'form' => $form->createView(),

        ));
    }


}