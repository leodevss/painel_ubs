<?php

use App\Services\Queue\NameAbbreviator;

it('abrevia para primeiro nome e inicial do último sobrenome', function (string $name, string $expected) {
    expect((new NameAbbreviator)->abbreviate($name))->toBe($expected);
})->with([
    ['Maria da Silva Souza', 'MARIA S.'],
    ['  josé   almeida ', 'JOSÉ A.'],
    ['Ângela Ávila', 'ÂNGELA Á.'],
    ['Cícero', 'CÍCERO'],
    ['', ''],
]);
