<?php


namespace App\Service;


use Symfony\Component\HttpFoundation\RequestStack;

class WSTask
{
    private $webService;

    public function __construct(Generale $generale, RequestStack $requestStack)
    {
        $this->webService = $generale->WebService(...);
        $this->requestStack = $requestStack;
    }

    public
    function getListTask($params)
    {
        return call_user_func($this->webService,'TASK','Liste',$params);
    }

    public
    function getDetails($id)
    {
        return call_user_func($this->webService, 'TASK', "DetailsTask/$id");
    }

    public
    function addTask($params)
    {
        return call_user_func($this->webService, 'TASK', 'AddTask',$params);
    }

    public
    function addCommitTask($params)
    {
        return call_user_func($this->webService, 'TASK', 'AddCommitTask',$params);
    }


    public
    function listeCommitTask($params)
    {
        return call_user_func($this->webService, 'TASK', 'ListeCommitTask',$params);
    }

}