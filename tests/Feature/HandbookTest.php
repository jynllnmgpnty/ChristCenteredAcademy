<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HandbookTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_handbook_page_can_be_accessed(): void
    {
        $response = $this->get('/handbook');
        $response->assertStatus(200);
        $response->assertSee('Student Handbook');
        $response->assertSee('Organizational Chart');
        $response->assertSee('Filemon D. Alejandro');
    }

    public function test_student_handbook_alias_route_works(): void
    {
        $response = $this->get('/student-handbook');
        $response->assertStatus(200);
        $response->assertSee('Student Handbook');
    }
}
