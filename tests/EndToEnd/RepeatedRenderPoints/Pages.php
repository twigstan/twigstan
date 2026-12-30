<?php

declare(strict_types=1);

namespace TwigStan\EndToEnd\RepeatedRenderPoints;

use Twig\Environment;

final readonly class Pages
{
    public function __construct(
        private Environment $twig,
    ) {}

    public function render(): void
    {
        $this->twig->render('@EndToEnd/RepeatedRenderPoints/a.twig', ['name' => 'a']);
        $this->twig->render('@EndToEnd/RepeatedRenderPoints/b.twig', ['name' => 'a']);
        $this->twig->render('@EndToEnd/RepeatedRenderPoints/c.twig', ['name' => 'c']);
    }
}
