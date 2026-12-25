<?php

test('tamu yang membuka root diarahkan ke halaman login', function () {
    $response = $this->get('/');

    $response->assertRedirect('/login');
});
