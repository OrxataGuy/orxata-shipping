<?php

test('the home page is public', function () {
    $this->get(route('home'))->assertOk();
});
