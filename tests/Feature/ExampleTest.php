<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Verify the SPA shell responds successfully for root and client-side routes.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->withoutVite();

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('HK.AI');

        $this->get('/support')
            ->assertStatus(200);
    }
}
