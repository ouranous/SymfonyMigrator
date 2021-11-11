<?php

namespace App\Controller\Generale;

use App\Service\WSCMS;
use App\Service\WSSejourHotel;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class IndexController extends AbstractController
{
    /**
     * @Route("/", name="accueil")
     */
    public function accueil(WSCMS $WSCMS, WSSejourHotel $hotel): Response
    {
        $twig_accueil = 'FrontCommun/accueil.html.twig';
        if (file_exists('../templates/accueil.html.twig'))
            $twig_accueil = 'accueil.html.twig';
        return $this->render($twig_accueil, [
            'elements' => $WSCMS->Element()['Elements'],
            'sliders' => $WSCMS->Slider()['Sliders'],
            'hotels' => $hotel->PackTopVente()['PackTopVente'],
        ]);

    }

    /**
     * @Route("/script")
     */
    public function script(): Response
    {
        mkdir('cache-webservices', 777);

        return new Response(1);
    }

    /**
     * @Route("/reset-cache-webservices/{name}")
     */
    public function resetCacheWebServices($name): Response
    {
        if (file_exists("cache-webservices/{$name}.json"))
            unlink("cache-webservices/{$name}.json");

        return new Response(1);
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
            'article' => $WSCMS->Article()['Articles'][$id]
        ]);
    }

    /**
     * @Route ("/article/{slug}", name="details-article")
     */
    public function article($slug,WSCMS $WSCMS):Response{
        $articles=$WSCMS->ArticlesElement()['ArticlesElement'];
        $element=array();
        $element['desktop']=array();
        $element['mobile']=array();
        $articlesDesktop=current($articles['desktop']);
        $articlesMobile=current($articles['mobile']);
        $element['desktop']=current(array_filter($articlesDesktop['elements'],function ($item) use ($slug){

            return in_array($slug,$item);
        }));

        $element['mobile']=current(array_filter($articlesMobile['elements'],function ($item) use ($slug){

            return in_array($slug,$item);
        }));


        if (!$element['desktop']) {
            throw $this->createNotFoundException('Article non trouvé');
        }
        if (!$element['mobile']) {
            throw $this->createNotFoundException('Article non trouvé');
        }

        return $this->render('article.html.twig',['articleDesktop'=>$element['desktop'],'articleMobile'=>$element['mobile']]);
    }

}