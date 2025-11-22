<?php


namespace App\Service;


use Symfony\Component\HttpFoundation\RequestStack;

class WSChat
{
    private $webService;

    public function __construct(Generale $generale, RequestStack $requestStack)
    {
        $this->webService = $generale->WebService(...);
        $this->requestStack = $requestStack;
    }

    public
    function addDiscussion($params)
    {
        return call_user_func($this->webService, 'CHAT', 'AddDiscussion',$params);
    }
    public
    function addLigne($params)
    {
        return call_user_func($this->webService, 'CHAT', 'AddLigne',$params);
    }

    public
    function listeDiscussion($params)
    {
        return call_user_func($this->webService, 'CHAT', 'ListeDiscussion',$params);
    }

    public
    function listeMessages($params)
    {
        return call_user_func($this->webService, 'CHAT', 'ListeMessages',$params);
    }
}