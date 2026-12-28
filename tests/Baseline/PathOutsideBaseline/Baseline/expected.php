<?php

declare(strict_types=1);

use TwigStan\Error\BaselineError;

return [
    new BaselineError(
        'Error in parent.',
        null,
        __DIR__ . '/../parent.html.twig',
        1,
    ),
];
