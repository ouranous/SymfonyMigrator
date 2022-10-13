<?php

namespace App\Twig\Extension;


class MacroWrapper
{
    protected $template = null;
    protected $_template = null;

    public function __construct(\Twig\TemplateWrapper $template_wrapper, ?\Twig\TemplateWrapper $_template_wrapper)
    {
        $this->template = $template_wrapper->unwrap();
        if ($_template_wrapper)
            $this->_template = $_template_wrapper->unwrap();
    }


    public function __call($method_name, $args)
    {
        if ($this->_template && method_exists($this->_template, 'macro_' . $method_name))
            return $this->_template->{'macro_' . $method_name}(...$args);
        return $this->template->{'macro_' . $method_name}(...$args);
    }
}