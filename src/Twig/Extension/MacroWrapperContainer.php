<?php

namespace App\Twig\Extension;


class MacroWrapperContainer
{
    const FOLDER = 'FrontCommun/macros';
    const _FOLDER = 'macros';

    protected $twig = null;
    protected $macros = [];

    public function __construct(\Twig\Environment $twig)
    {
        $this->setTwig($twig)
            ->load();
    }

    public function get($macro)
    {
        return $this->macros[$macro] ?? null;
    }

    protected function load()
    {
        foreach ($this->getTwig()->getLoader()->getPaths() as $path) {
            if (!is_dir($path . '/' . self::FOLDER)) continue;
            $this->loadMacros($path . '/' . self::FOLDER);
        }
    }

    protected function loadMacros($path, $_path = "")
    {
        $files = scandir($path);
        foreach ($files as $file) {
            if (is_dir($path . '/' . $file) && $file != "." && $file != "..")
                $this->loadMacros("$path/$file", "{$_path}{$file}/");
            else
                if ($this->isTemplate($file))
                    $this->loadMacro("{$_path}{$file}");
        }

    }

    protected function loadMacro($file)
    {
        $name = pathinfo((string) $file);
        $name=implode('.',array_merge($name['dirname']=='.'?[]:explode('/',$name['dirname']),[$name['filename']]));
            if (!isset($this->macros[$name])) {
            $_template_wrapper = file_exists(__DIR__ .'/../../../templates/'.self::_FOLDER . '/' . $file) ? $this->getTwig()->load(self::_FOLDER . '/' . $file) : null;
            $this->macros[$name] = new MacroWrapper($this->getTwig()->load(self::FOLDER . '/' . $file), $_template_wrapper);
        }
    }

    protected function isTemplate($file)
    {
        return in_array(pathinfo((string) $file, PATHINFO_EXTENSION), ['html', 'twig',]);
    }

    protected function setTwig(\Twig\Environment $twig)
    {
        $this->twig = $twig;
        return $this;
    }

    protected function getTwig()
    {
        return $this->twig;
    }

    public function __call($method_name, $args)
    {
        return $this->get($method_name);
    }
}