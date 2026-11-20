<?php

test('public registration screen is not available and returns 404', function () {
    $response = $this->get('/register');

    $response->assertNotFound();
});

test('public registration post endpoint is not available and returns 404', function () {
    $response = $this->post('/register', [
        'name' => 'Pengguna Publik',
        'email' => 'publik@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertNotFound();
});
