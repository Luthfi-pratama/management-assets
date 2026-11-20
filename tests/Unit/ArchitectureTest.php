<?php

test('app does not use debugging functions')
    ->expect(['dd', 'dump', 'ray'])
    ->not->toBeUsed();
