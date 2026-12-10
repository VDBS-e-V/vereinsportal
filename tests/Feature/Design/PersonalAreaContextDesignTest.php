<?php

it('uses the current personal area as the header context', function () {
    $user = designViewer();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('<a class="vdbs-header__brand" href="'.route('home').'">', false)
        ->assertSee('<span class="vdbs-header__title">Start</span>', false);

    $this->get(route('account.home'))
        ->assertOk()
        ->assertSee('<a class="vdbs-header__brand" href="'.route('account.home').'">', false)
        ->assertSee('<span class="vdbs-header__title">Konto</span>', false);
});
