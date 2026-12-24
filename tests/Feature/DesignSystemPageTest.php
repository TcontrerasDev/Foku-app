<?php

use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('guests can view the design system components preview', function () {
    $this->get(route('design-system'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('design-system'));
});
