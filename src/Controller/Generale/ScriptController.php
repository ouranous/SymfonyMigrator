<?php

namespace App\Controller\Generale;

use App\Service\WSCMS;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Yaml\Yaml;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;

/**
 * @IsGranted("IS_AUTHENTICATED_ANONYMOUSLY")
 */
class ScriptController extends AbstractController
{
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
     * @Route("/")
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

        if (!is_null($produit) && $produit != "all") {
            file_put_contents( "{$this->getParameter('kernel.project_dir')}/public/ConditionVente/condition_$produit.html", $WSCMS->ConditionVente(['produit' => $produit])['ConditionVente']["texte"]);
            return new Response("{$this->getParameter('kernel.project_dir')}/public/ConditionVente/condition_$produit.html");
            return new Response("Operation successfully completed");
        }

        return new Response("erreur");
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