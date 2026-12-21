<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_halaman_awal_menampilkan_landing_page_untuk_tamu(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Natyarzaav')
            ->assertSee(route('login'), false)
            ->assertSee(route('recruitment.public.create'), false)
            ->assertSee(route('recruitment.public.status'), false);
    }
}
