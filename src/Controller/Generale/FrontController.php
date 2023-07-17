<?php

namespace App\Controller\Generale;

use App\Entity\LogCache;
use App\Service\Generale;
use App\Service\WSCMS;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Session\SessionInterface as Session;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Yaml\Yaml;

/**
 * @Route("/front")
 */
class FrontController extends AbstractController
{
    public function __construct(Generale $service)
    {
        $this->service = $service;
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
        if (file_exists('../var/site-en-maintenance.php')) {
            $checked = true;
            $result = include '../var/site-en-maintenance.php';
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
                file_put_contents('../var/site-en-maintenance.php', '<?php return ' . var_export($array, true) . ';');
            } elseif (file_exists('../var/site-en-maintenance.php')) unlink('../var/site-en-maintenance.php');
            $this->addFlash('success', "Opération terminé avec succès");
            return $this->redirectToRoute('maintenance_site');
        }

        return $this->render('maintenance_site.html.twig', ['form' => $form->createView(), 'ip' => $request->getClientIp()]);
    }

    /**
     * @Route("/change-devise/{code}", name="change_devise")
     */
    public function changeDevise($code, WSCMS $WSCMS, Session $session): Response
    {
        $devises = array_column($WSCMS->Devise()['Devises'], null, 'code');
        $session->set('devise', $devises[$code]);
        return $this->redirect(isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '/');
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
                foreach (explode(",", $langues) as $i => $langue)
                    file_put_contents("{$this->getParameter('kernel.project_dir')}/translations/messages+intl-icu.$langue.yaml", Yaml::dump(array_combine($mots, array_column($data, $i + 1))));
                file_put_contents("{$this->getParameter('kernel.project_dir')}/translations/messages+intl-icu.$langue.yaml", Yaml::dump(array_combine($mots, $mots)));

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
            if (file_exists("{$this->getParameter('kernel.project_dir')}/translations/messages+intl-icu.$langue.yaml"))
                $allTranslations[$langue] = Yaml::parse(file_get_contents("{$this->getParameter('kernel.project_dir')}/translations/messages+intl-icu.$langue.yaml"));
        }

        if (file_exists("{$this->getParameter('kernel.project_dir')}/translations/messages+intl-icu.all.yaml"))
            $translation = Yaml::parse(file_get_contents("{$this->getParameter('kernel.project_dir')}/translations/messages+intl-icu.all.yaml"));
        return new JsonResponse([
            'translation' => $translation,
            'allTranslations' => $allTranslations
        ]);
    }

    /**
     * @Route("/sitemap-robots")
     */
    public function seoSitemapRobots(Request $request)
    {
        $seo = json_decode($request->getContent(), true);

        file_put_contents("{$this->getParameter('kernel.project_dir')}/public/robots.txt", $seo['robots']);
        file_put_contents("{$this->getParameter('kernel.project_dir')}/public/sitemap.xml", $seo['sitemap']);

        return new Response(1);
    }

    /**
     * @Route("/change-langue/{langue}", name="change_langue")
     */
    public function changeLangue($langue, Session $session)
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

    /**
     * @Route ("/villas-appartements", name="villas_appartement")
     */
    public function villasAppartement()
    {
        return $this->render($this->service->checkCustomTemplate('comming-soon.html.twig'));
    }

    /**
     * @Route ("/navette-aeroport", name="navette_aeroport")
     */
    public function navetteAeroport()
    {
        return $this->render($this->service->checkCustomTemplate('comming-soon.html.twig'));
    }

    /**
     * @Route ("/visa-assurances", name="visa_assurances")
     */
    public function visaAssurances()
    {
        return $this->render($this->service->checkCustomTemplate('comming-soon.html.twig'));
    }

    private $key_crypt = '$octa|soft@os#travel';

    /**
     * @Route("/script")
     */
    public function script(WSCMS $WSCMS): Response
    {
        $session = $this->get('session');
        if (isset($_GET['domaine-back'])) return new Response($_SERVER[$this->get('session')->get('DOMAINE_BACK', 'DOMAINE_BACK')]);

        if (isset($_GET['force-templates-front-commun']))
            if ($_GET['force-templates-front-commun'])
                $session->set('force-templates-front-commun', 1);
            else
                $session->remove('force-templates-front-commun');


        if (isset($_GET['countryCode'])) {
            $this->get('session')->set('DOMAINE_BACK', 'DOMAINE_BACK');
            $countryCode = strtoupper($_GET['countryCode']);
            if (isset($_SERVER["DOMAINE_BACK_$countryCode"]))
                $this->get('session')->set('DOMAINE_BACK', "DOMAINE_BACK_$countryCode");
        }

        return new Response("<span style='color:green'>Opération terminée avec succès</span>");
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
     * @Route ("/create-file-condition-vente/{produit}")
     */
    public function conditionVente($produit, WSCMS $WSCMS): Response
    {
        sleep(2);
        file_put_contents("{$this->getParameter('kernel.project_dir')}/public/ConditionVente/condition_$produit.html", $WSCMS->ConditionVente(['produit' => $produit])['ConditionVente']["texte"]);
        return new Response("Operation successfully completed");
    }

    /**
     * @Route("/redirect-dev-route", name="redirect_dev_route")
     */
    public function redirectDevRouteAction()
    {
        $HTTP_HOST = $_SERVER['HTTP_HOST'];
        $HTTP_REFERER = $_SERVER['HTTP_REFERER'];
        if (strpos($HTTP_REFERER, "index_dev.php/")) $HTTP_REFERER = str_replace('/index_dev.php', '', $HTTP_REFERER); else
            $HTTP_REFERER = str_replace($HTTP_HOST, $HTTP_HOST . '/index_dev.php', $HTTP_REFERER);
        return $this->redirect($HTTP_REFERER);
    }

    /**
     * @Route("/reset-cache-webservices/{name}", name="reset_cache_webservices", defaults={"name"="all"})
     */
    public function resetCacheWebServices($name,/*EntityManagerInterface $em,*/ Request $request): Response
    {
        if ($name == 'list') {
            $dirs = array_filter(glob('cache-webservices/*'), 'is_dir');
            $dirs = array_map(function ($d) {
                $d = str_replace('cache-webservices/', '', $d);
                return "Reset Cache <a target='_blank' href='/reset-cache-webservices/$d'>$d</a>";
            }, $dirs);
            return new Response('<ul><li>' . implode('</li><li>', $dirs) . '</li></ul>');
        }
        $endpoint = $request->headers->get('clienthost');

        $sub_dir = array_filter($_SERVER, function ($v, $k) use ($endpoint) {
            return strpos($k, 'DOMAINE_BACK') !== false && $v == $endpoint;
        }, ARRAY_FILTER_USE_BOTH);
        if (!empty($sub_dir))
            $sub_dir = key($sub_dir);
        else
            $sub_dir = "";

        $sub_dir = str_replace('DOMAINE_BACK', '', $sub_dir);
        if ($sub_dir == '')
            $sub_dir = "data";

        if ($_SERVER['VERSION_CACHE'] == 1) {
            if ($name == "all")
                $cmd = "rm -rf cache-webservices/*";
            else
                $cmd = "rm -rf cache-webservices/{$name}/{$sub_dir}";
            shell_exec($cmd);
        }

        if ($_SERVER['VERSION_CACHE'] == 2) {
            /* $log = new LogCache($name, 'deleted');
        $this->em->persist($log);
        $this->em->flush();*/
        }

        return new Response("Operation successfully completed : $cmd");
    }
}