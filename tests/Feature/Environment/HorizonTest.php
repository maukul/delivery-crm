<?php

it('shows the queue dashboard in the local environment', function () {
    app()->detectEnvironment(fn () => 'local');

    $this->get('/horizon')->assertOk();
});

it('hides the queue dashboard in production', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('/horizon')->assertForbidden();
});
