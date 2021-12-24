<?php

namespace App\Controller\Generale;

use App\Service\WSCMS;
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

class IndexController extends AbstractController
{
    /**
     * @Route("/", name="accueil")
     */
    public function accueil(WSCMS $WSCMS, WSSejourHotel $hotel): Response
    {
      /* dd($hotel->FlashPromo());*/
        $twig_accueil = 'FrontCommun/accueil.html.twig';
        if (file_exists('../templates/accueil.html.twig'))
            $twig_accueil = 'accueil.html.twig';
        return $this->render($twig_accueil, [
            'elements' => $WSCMS->Element()['Elements'],
            'sliders' => $WSCMS->Slider()['Sliders'],
            'hotels' => $hotel->PackTopVente()['PackTopVente'],
            'hotelsRecommandes' => $hotel->PackBonPlan()['PackBonPlan'],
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
    public function changeLangue($langue, SessionInterface $session){
        $session->set('langue-translat',$langue);
        return $this->redirect($_SERVER['HTTP_REFERER']);
    }

    /**
     * @Route("/shell/{cmd}",defaults={"cmd":null})
     */
    public function shellExecAction($cmd = null, Request $request)
    {
        $cmds = array(
            "git" => "git remote -v",
            "pull" => "source _updateGit.sh",
            "reset" => "git reset --hard",
            "reboot" => "sudo reboot",
            "cache" => "rm -rf bin/cache",
            "cache-dev" => "rm -rf bin/cache/dev",
            "php" => "php -v"
        );
        if (!isset($cmds[$cmd])) {
            $txtCmds = "";
            foreach ($cmds as $key => $_cmd) {
                $txtCmds .= "<div><b>" . $key . "</b>  :  <i style='color: #b91313;font-size: 14px'>" . $_cmd . "</i></div>";
            }
            return new Response($txtCmds);
        }
        exec("cd ..&&" . $cmds[$cmd], $output, $worked);
        if ($worked != 0) return new Response("Erreur");
        return new Response(implode('<br>', $output));
    }

    /**
     * @Route("/script")
     */
    public function script(): Response
    {
        $host = '163.172.249.10';
        $port = 22;
        $username = 'root';
        $password = 'V$*@P4PVPRbPW+gD';

        $connection = ssh2_connect($host, $port);
        ssh2_auth_password($connection, $username, $password);
        $stream = ssh2_exec($connection, 'ls');
        stream_set_blocking($stream, true);
        $stream_out = ssh2_fetch_stream($stream, SSH2_STREAM_STDIO);
        $stream_out = stream_get_contents($stream_out);

        echo trim($stream_out);

        ssh2_disconnect($connection);
        unset($connection);
        return new Response(1);
    }

    /**
     * @Route("/check-cache-webservices")
     */
    public function checkCacheWebservices(): Response
    {
        $right_access = false;
        $folder_existe = false;
        try {
            if (!is_dir('cache-webservices'))
                mkdir('cache-webservices', 777);
            $folder_existe = is_dir('cache-webservices');
            if (substr(sprintf('%o', fileperms('cache-webservices')), -3) != '777')
                exec('chmod -R 777 '.realpath('cache-webservices'), $output, $worked);
            $right_access =(substr(sprintf('%o', fileperms('cache-webservices')), -3) == '777');
        } catch (\Exception $exception) {
        }

        return new JsonResponse([
            'folder-existe' => $folder_existe,
            'right-access' => $right_access,
            'fileperms' => substr(sprintf('%o', fileperms('cache-webservices')), -3),
            'realpath'=>realpath('cache-webservices')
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
        if ($request->isMethod('POST') && $request->isXmlHttpRequest()) {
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
        }

        return $this->render('FrontCommun/contact.html.twig', array(
            'infoAgence' => $infoAgence,
            'form' => $form->createView(),

        ));
    }


    private function message($data, $agence)
    {
        return \Swift_Message::newInstance()
            /*->setSubject('contact')*/
            ->setFrom($data['email'])
            ->setReplyTo($data['email'])
            ->setTo($agence['contactEmail'])
            ->setContentType("text/html")
            ->setBody($this->get('templating')->render('contact_mail_body.html.twig', array(
                'nom' => $data['nom'],
                'gsm' => $data['gsm'],
                'message' => $data['message'],
                'telephone' => $data['telephone'],
            )))
            ->setCharset("utf-8");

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

            $details =$hotels;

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




}