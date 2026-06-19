<?php

test('hotel page loads successfully at homepage', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
    $response->assertSee('Hotel Room Booking');
});
