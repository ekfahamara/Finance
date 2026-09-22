<?php

test('the root path redirects to admin panel', function () {
    $response = $this->get('/');

    $response->assertRedirect('/admin');
});
