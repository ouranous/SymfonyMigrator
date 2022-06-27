<?php
namespace App\Twig\Extension;


class MacroWrapper {
    protected $template = null;

    public function __construct(\Twig\TemplateWrapper $template_wrapper) {
        $this->template = $template_wrapper->unwrap();
    }

    public function __call($method_name, $args){
        return $this->template->{'macro_'.$method_name}(...$args);
    }
}