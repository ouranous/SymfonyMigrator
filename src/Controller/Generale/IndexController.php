<?php

namespace App\Controller\Generale;

use App\Service\Generale;
use App\Service\WSCMS;
use App\Service\WSEspaceAffilie;
use App\Service\WSSejourHotel;
use App\Twig\Extension\GeneraleExtension;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

require __DIR__ . '/../../../public/NetSSH/Net/SSH2.php';

class IndexController extends AbstractController
{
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
           $amicale=[
               'amicale'=>[
                   'libelle'=>'',
                   'tel'=>'',
                   'fax'=>'',
                   'email'=>'',
                   'matriculeFiscale'=>'',
                   'registreCommercie'=>'',
                   'adresse'=>'',
                   'path'=>$path
               ]
           ];

            $a = $affilie->ProfileAgence($amicale);
            if (!isset($a['Error']))
                $file->move($uploadRootDir, $path);
        }

        $voyage = array();
        $circuit = array();
        $twig_accueil = 'FrontCommun/accueil.html.twig';
        if (file_exists('../templates/accueil.html.twig'))
            $twig_accueil = 'accueil.html.twig';
        else {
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
        }


        return $this->render($twig_accueil, [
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
        return $this->render('FrontCommun/comming-soon.html.twig');
    }

    private $key_crypt = '$octa|soft@os#travel';

    /**
     * @Route("/shell",name="shell_exec")
     */
    public function shellExecAction(Generale $service, Request $request)
    {
        $cmd = $request->get('cmd');
        $otherCMD = $request->get('otherCMD');
        $server_addr = $_SERVER['SERVER_ADDR'];
        $server_name = $_SERVER['SERVER_NAME'];
        $realpath = realpath('.');
        if ($request->get('server_name')) {
            $server_name = $request->get('server_name');
            $server_addr = gethostbyname($server_name);
        }

        $cmds = [];
        if ($request->get('password') == 'adminoctasoft' or $this->get('session')->get('password') == 'adminoctasoft') {
            $this->get('session')->set('password', 'adminoctasoft');
            $cmds = [
                '(x)git-reset' => 'git reset --hard',
                '(x)pull-origin' => 'git pull origin master',
                'pull-front-commun' => 'git pull front-commun master',
                'update-db' => "php bin/console doctrine:schema:update --force --dump-sql",
                '(x)rm-cache' => 'rm -rf var/cache',
                'clear-cache' => "php bin/console cache:clear --env=prod",
                '(x)opcache' => "php opcache.php",
                '(x)check-temp' => "check temporaire folder"
            ];
        }

        if ($cmd or $otherCMD) {
            try {
                $access_servers = json_decode(file_get_contents('https://os-travel.com/access_servers.json'), true);
                $access_server = $service->decryption($access_servers[$server_addr], $this->key_crypt);

                $username = explode(' ', $access_server)[0];
                $password = explode(' ', $access_server)[1];

                $ssh = new \Net_SSH2($server_name);
                if (!$ssh->login($username, $password))
                    exit('Login Failed');

                $search = ['front-commun', 'php '];
                $replace = ['https://MaachaArbi@bitbucket.org/MaachaArbi/front-commun.git', '/opt/plesk/php/7.2/bin/php -d memory_limit=-1 '];

                if ($otherCMD)
                    $cmd = str_replace($search, $replace, $otherCMD);
                else
                    $cmd = str_replace($search, $replace, $cmds[$cmd]);

                if ($cmd == 'check temporaire folder') {
                    foreach (['cache-webservices'] as $dir)
                        if (!is_dir($dir))
                            $ssh->exec("mkdir $realpath/$dir --mode=777");
                        elseif (substr(sprintf('%o', fileperms($dir)), -3) != '777')
                            $ssh->exec("chmod -R 777 $realpath/$dir");
                    return new Response('<br>' . 'Opération terminé avec succès');
                } else
                    return new Response('<br>' . $ssh->exec("cd $realpath && cd .. && $cmd"));
            } catch (\Exception $exception) {
                return new Response("<span style='color: red'>{$exception->getMessage()}  - File: {$exception->getFile()} - Line: {$exception->getLine()}</span>");
            }
        }

        return $this->render('FrontCommun/Generale/shell.html.twig', [
            'cmds' => $cmds,
            'server_name' => $server_name,
            'infos' => shell_exec("echo '<b>Repo Git</b>' && git remote -v")
        ]);
    }

    /**
     * @Route("/script")
     */
    public function script(): Response
    {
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
        return $this->render('blogs/liste-blogs.html.twig', [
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
        return $this->render('blogs/detail-blogs.html.twig', [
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


        return $this->render('articles/article.html.twig', ['articleDesktop' => $element['desktop'], 'articleMobile' => $element['mobile']]);
    }

    /**
     * @Route ("/contact", name="contact")
     */
    public function contact(Request $request, GeneraleExtension $generaleExtension): Response
    {

        $agence = $generaleExtension->getAgence();
        $infoAgence = $generaleExtension->getAgence()['information'];

        $form = $this->createFormBuilder()
            ->add('email', EmailType::class, array('required' => TRUE))
            ->add('nom', TextType::class, array('required' => TRUE))
            ->add('gsm', TextType::class, array('required' => false))
            ->add('telephone', TextType::class, array('required' => false))
            ->add('message', TextareaType::class, array('required' => TRUE));
        $form = $form->getForm();
        /* if ($request->isMethod('POST') && $request->isXmlHttpRequest()) {
             try {
                 parse_str($request->request->get('form'), $form);
                 $data = $form['form'];


                 $message = $this->message($data, $agence);
                 $result = $this->get('mailer')->send($message);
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
         }*/

        return $this->render('FrontCommun/contact.html.twig', array(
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


        return $this->render('SejourHotel/landing-page.html.twig',
            [
                'details' => $details,
                /*'bannier' => $flashPromo['bannier']*/
            ]);
    }

    /**
     * showVoyage
     * showCircuits
     * showTopHotelTunisie
     * showHotelsRecommandes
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

        return $this->render('FrontCommun/showVoyage.html.twig',['groupe'=>$elements]);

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

        return $this->render('FrontCommun/showCircuits.html.twig',['groupe'=>$elements]);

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
        return $this->render('FrontCommun/show-hotels-tunisie.html.twig', ['groupe' => $elements, 'hotels' => $hotel->PackTopVente()['PackTopVente']]);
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
        return $this->render('FrontCommun/show-hotels-recommande.html.twig', ['groupe' => $elements, 'hotels' => $hotel->PackBonPlan()['PackBonPlan']]);
    }

}