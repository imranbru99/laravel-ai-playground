<?php

it('returns a successful response for the home page', function (): void {
    $response = $this->get('/');

    $response->assertSuccessful();
});
