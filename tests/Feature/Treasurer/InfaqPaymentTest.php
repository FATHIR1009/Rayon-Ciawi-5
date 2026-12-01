<?php

namespace Tests\Feature\Treasurer;

use App\Models\InfaqPayment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InfaqPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function treasurer(): User
    {
        return User::factory()->create(['role' => User::ROLE_TREASURER]);
    }

    public function test_treasurer_can_view_infaq_page(): void
    {
        Student::factory()->create();

        $this->actingAs($this->treasurer())
            ->get(route('treasurer.infaq.index'))
            ->assertOk()
            ->assertSee('Riwayat Infaq');
    }

    public function test_treasurer_can_store_infaq(): void
    {
        $student = Student::factory()->create();

        $response = $this->actingAs($this->treasurer())->post(route('treasurer.infaq.store'), [
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
            'amount_berbagi' => 2000,
            'amount_masjid' => 3000,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('infaq_payments', [
            'student_id' => $student->id,
            'amount_berbagi' => 2000,
            'amount_masjid' => 3000,
        ]);
    }

    public function test_infaq_requires_at_least_one_amount(): void
    {
        $student = Student::factory()->create();

        $response = $this->actingAs($this->treasurer())
            ->from(route('treasurer.infaq.index'))
            ->post(route('treasurer.infaq.store'), [
                'student_id' => $student->id,
                'payment_date' => now()->toDateString(),
                'amount_berbagi' => 0,
                'amount_masjid' => 0,
            ]);

        $response->assertRedirect(route('treasurer.infaq.index'));
        $response->assertSessionHasErrors('amount_berbagi');
        $this->assertSame(0, InfaqPayment::count());
    }

    public function test_treasurer_can_delete_infaq(): void
    {
        $infaq = InfaqPayment::factory()->create();

        $this->actingAs($this->treasurer())
            ->delete(route('treasurer.infaq.destroy', $infaq))
            ->assertRedirect();

        $this->assertDatabaseMissing('infaq_payments', ['id' => $infaq->id]);
    }
}
