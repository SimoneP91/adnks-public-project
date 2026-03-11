<?php

declare(strict_types=1);

class TemplateEngine
{
    private string $viewsPath;
    private array $data = [];
    private ?string $layout = null;

    public function __construct(string $viewsPath = '')
    {
        $this->viewsPath = $viewsPath ?: __DIR__ . '/../views';
    }

    public function assign(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function assignAll(array $data): void
    {
        $this->data = array_merge($this->data, $data);
    }

    public function setLayout(string $layout): void
    {
        $this->layout = $layout;
    }

    public function render(string $template, array $data = []): string
    {
        $this->assignAll($data);

        ob_start();
        $this->renderTemplate($template);
        $content = ob_get_clean();

        if ($this->layout) {
            $this->assign('content', $content);
            ob_start();
            $this->renderTemplate("layouts/{$this->layout}");
            $content = ob_get_clean();
        }

        return $content;
    }

    public function display(string $template, array $data = []): void
    {
        echo $this->render($template, $data);
    }

    private function renderTemplate(string $template): void
    {
        $templatePath = $this->viewsPath . '/' . $template . '.php';

        if (!file_exists($templatePath)) {
            throw new Exception("Template not found: $templatePath");
        }

        extract($this->data);
        include $templatePath;
    }

    public function include(string $template, array $data = []): void
    {
        $originalData = $this->data;
        $this->assignAll($data);
        $this->renderTemplate($template);
        $this->data = $originalData;
    }

    public function partial(string $partial, array $data = []): void
    {
        $this->include("partials/{$partial}", $data);
    }
}