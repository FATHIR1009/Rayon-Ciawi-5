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
        $treasurer = $this->treasurer();

        $response = $this->actingAs($treasurer)->post(route('treasurer.infaq.store'), [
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
            'status' => InfaqPayment::STATUS_VERIFIED,
            'verified_by' => $treasurer->id,
        ]);
    }

    public function test_treasurer_can_verify_pending_infaq_with_one_click(): void
    {
        $treasurer = $this->treasurer();
        $infaq = InfaqPayment::factory()->pending()->create();

        $this->actingAs($treasurer)
            ->patch(route('treasurer.infaq.verify', $infaq))
            ->assertRedirect();

        $this->assertDatabaseHas('infaq_payments', [
            'id' => $infaq->id,
            'status' => InfaqPayment::STATUS_VERIFIED,
            'verified_by' => $treasurer->id,
        ]);
        $this->assertNotNull($infaq->fresh()->verified_at);
    }

    public function test_infaq_page_shows_pending_reports_and_approve_button(): void
    {
        InfaqPayment::factory()->pending()->create([
            'payment_date' => now()->toDateString(),
        ]);

        $this->actingAs($this->treasurer())
            ->get(route('treasurer.infaq.index'))
            ->assertOk()
            ->assertSee('MENUNGGU')
            ->assertSee('Setujui');
    }

    public function test_treasurer_cannot_store_duplicate_infaq_for_the_same_date(): void
    {
        $student = Student::factory()->create();

        InfaqPayment::factory()->create([
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
        ]);

        $response = $this->actingAs($this->treasurer())
            ->from(route('treasurer.infaq.index'))
            ->post(route('treasurer.infaq.store'), [
                'student_id' => $student->id,
                'payment_date' => now()->toDateString(),
                'amount_berbagi' => 2000,
            ]);

        $response->assertSessionHasErrors('payment_date');
        $this->assertSame(1, InfaqPayment::count());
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
