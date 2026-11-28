<?php

it('returns the welcome page', function () {
    $this->get('/')->assertOk();
});
