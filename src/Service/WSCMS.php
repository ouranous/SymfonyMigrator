<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\Session\SessionInterface as Session;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class WSCMS
{
    public function __construct(Generale $generale, AuthorizationCheckerInterface $authorizationChecker, Session $session)
    {
        $this->webService = [$generale, 'WebService'];
        $this->authorizationChecker = $authorizationChecker;
        $this->session = $session;
    }


    public
    function Pays()
    {
        return call_user_func($this->webService, 'CMS', 'Pays', [], true);
    }

    public
    function Ville()
    {
        return call_user_func($this->webService, 'CMS', 'Ville', [], true);
    }

    public
    function Hotel()
    {
        return call_user_func($this->webService, 'CMS', 'Hotel', ['B2B' => $_SERVER['APP_ACCESS_CONTROL'] == 'ROLE_CLIENT_B2B'], true);
    }

    public
    function GroupeVillesHotels()
    {
        return call_user_func($this->webService, 'CMS', 'GroupeVillesHotels', [], true);
    }

    public
    function BlocBootstrap()
    {
        return call_user_func($this->webService, 'CMS', 'BlocBootstrap', [], true);
    }

    public
    function Article()
    {
        return call_user_func($this->webService, 'CMS', 'Article', [], true);
    }

    public
    function BlocHtml()
    {
        return call_user_func($this->webService, 'CMS', 'BlocHtml', [], true);
    }

    public
    function Partenaire()
    {
        return call_user_func($this->webService, 'CMS', 'Partenaire', [], true);
    }

    public
    function LienElement()
    {
        return call_user_func($this->webService, 'CMS', 'LienElement', [], true);
    }

    public
    function Slider()
    {
        $sliders = call_user_func($this->webService, 'CMS', 'Slider', ['B2B' => $_SERVER['APP_ACCESS_CONTROL'] == 'ROLE_CLIENT_B2B'], true);
        
        $sliders['Sliders']['desktop'] = array_filter($sliders['Sliders']['desktop'], 'self::filtreSlider');
        $sliders['Sliders']['mobile'] = array_filter($sliders['Sliders']['mobile'], 'self::filtreSlider');

        return $sliders;
    }

    function filtreSlider($item)
    {
        $todays = new \DateTime("now");
        return $todays >= new \DateTime($item['dateDebutAffichage']) and $todays <= new \DateTime($item['dateFinAffichage']);
    }

    public
    function Element()
    {
        return call_user_func($this->webService, 'CMS', 'Element', ['B2B' => $_SERVER['APP_ACCESS_CONTROL'] == 'ROLE_CLIENT_B2B'], true);
    }

    public
    function Agence()
    {
        $this->session->set('agence', call_user_func($this->webService, 'CMS', 'Agence', [], true));
        return $this->session->get('agence');
    }

    public
    function Amicale()
    {
        return call_user_func($this->webService, 'CMS', 'InfosAmicale');
    }

    public
    function PointVente()
    {
        return call_user_func($this->webService, 'CMS', 'PointVente', [], true);
    }

    public
    function NewsLetter($params)
    {
        return call_user_func($this->webService, 'CMS', 'NewsLetter', $params);
    }

    public
    function ModePayement($params)
    {
        return call_user_func($this->webService, 'CMS', 'ModePayement', $params);
    }

    public
    function ConfigurationPayement()
    {
        return call_user_func($this->webService, 'CMS', 'ConfigurationPayement', [], true);
    }

    public
    function Referencement()
    {
        return call_user_func($this->webService, 'CMS', 'Referencement', [], true);
    }

    public
    function ReferencementRoute()
    {
        return call_user_func($this->webService, 'CMS', 'ReferencementRoute', [], true);
    }

    public
    function ArticlesElement()
    {
        return call_user_func($this->webService, 'CMS', 'ArticlesElement', [], true);

    }

    public
    function ConfigFrontOffice()
    {
        //https://domaine-back/admin/config/frontoffice/configuration-front-office/config?default-config
        $defaultConfig = '{"VOYAGE":{"BLOCS_DETAILS":1,"BLOC_CARNET":1,"TEXT_SELECT_PERIODES":"libelle","ADD_SELECT_PACK":"non","TYPE_CHAMP_PERIODE":"select","BLOC_THEMES_VO":"afficher-theme","INTERVALLE_PAGINATION":"10-30-50-100default100"},"HOTEL":{"DETAILS_VERSION_FILTRE":1,"DETAILS_BLOC_ALBUMS":1,"LOADING_LIST":"classique","BLOC_CHAMBRE_TARIFS":"pension-room","TYPE_INPUT_CHAMBRE":"select","MODELE_SELECT_VILLE_HOTEL":"typeahead","SEARCH_RECOMMENDED":"Hammamet","INFO_SELECT_CHAMBRE":"sur-select-chambre","COND_ANNUL_TARIF_DISPO":"sous-occupations-chambres","DEFAULT_OPEN_BLOC_CHAMBRE_TARIFS":"close","DESCRIPTION_BLOC_HOTEL":"icons","TRI_RESULTAT":"prix-asc","BLOC_FILTRE":1,"INPUT_OCCUPATIONS":"popup","INTERVALLE_PAGINATION":"10-30-50-100default10","MAX_ADULTE":"10","MAX_ENFANT":"4","MIN_AGE_ENFANT":"1","MAX_AGE_ENFANT":"17","DETAILS_BEFORE_TARIFS_DISPO":"non","INPUT_MATRICULE_TARIFS_DISPO":"non","CHECK_IMG_RECOMMANDED":false},"GENERALE":{"RECAPTCHA_FORM":"non","NUMEROTATION_TITLE_FORM":"non","STYLESHEETS":"","COUPON_REDUCTION":"non","CONFIG_MAQUETTE":0}}';
        $configs = call_user_func($this->webService, 'CMS', 'ConfigFrontOffice', [], true);

        /*if (!is_array($configs))
            $configs['ConfigFrontOffice'] = json_decode($defaultConfig, true);
        else*/
        foreach (json_decode($defaultConfig, true) as $key => $config)
            foreach ($config as $_key => $item)
                if (!isset($configs['ConfigFrontOffice'][$key][$_key]))
                    $configs['ConfigFrontOffice'][$key][$_key] = $item;

        return $configs;
    }

    public
    function ReseauxSociaux()
    {
        return call_user_func($this->webService, 'CMS', 'ReseauxSociaux', [], true);
    }

    public
    function Devise()
    {
        return call_user_func($this->webService, 'CMS', 'Devise', [], true);
    }

    public
    function SendMailLibre($params)
    {
        return call_user_func($this->webService, 'CMS', 'SendMailLibre', $params);
    }

    public
    function CouponReduction($params)
    {
        return call_user_func($this->webService, 'CMS', 'CouponReduction', $params);
    }

    public
    function ConditionVente()
    {
        return call_user_func($this->webService, 'CMS', 'ConditionVente', [], true);
    }

    public
    function Gallery()
    {
        return call_user_func($this->webService, 'CMS', 'Gallery', [], true);

    }

}




