<?php

namespace Tests\Feature;

use App\Models\CsmResponse;
use App\Models\Receiving;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CsmResponseTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_csm_responses()
    {
        $this->get(route('csm.index'))->assertRedirect(route('login'));
        $this->get(route('csm.summary'))->assertRedirect(route('login'));
        $this->get(route('csm.create'))->assertRedirect(route('login'));
    }

    public function test_staff_can_save_and_view_feedback_without_optional_client_information()
    {
        $staff = User::factory()->create();
        $this->actingAs($staff);

        $this->get(route('csm.create'))
            ->assertOk()
            ->assertSee('Client Satisfaction Measurement');

        $this->post(route('csm.store'), [
            'interventions' => ['Market Services'],
            'quantity' => '12 producers',
            'intervention_details' => 'Market linkage assistance',
            'cc1' => 1,
            'cc2' => 2,
            'cc3' => 1,
            'overall_rating' => 4,
            'sqd1' => 4,
            'sqd7' => 5,
            'tdd1' => 3,
            'suggestions' => 'Continue the service.',
        ])->assertRedirect();

        $response = CsmResponse::firstOrFail();
        $this->assertSame(['Market Services'], $response->interventions);
        $this->assertSame($staff->id, $response->submitted_by);
        $this->assertNull($response->receiving_id);
        $this->assertNull($response->client_first_name);

        $this->get(route('csm.show', $response->id))
            ->assertOk()
            ->assertSee('Print exact form')
            ->assertSee(route('csm.print', $response->id), false);
    }

    public function test_optional_client_information_is_saved_and_included_in_print_view()
    {
        $this->actingAs(User::factory()->create())
            ->post(route('csm.store'), [
                'client_type' => 'Citizen',
                'beneficiary_type' => 'Individual',
                'beneficiary_categories' => ['Farmer'],
                'registration_id' => 'RSBSA-123',
                'contact_number' => '09123456789',
                'client_first_name' => 'Ana',
                'client_last_name' => 'Dela Cruz',
                'address_region' => 'Region I',
                'sex' => 'F',
                'birthdate' => '1990-04-15',
                'client_flags' => ['PWD'],
                'interventions' => ['Training'],
                'overall_rating' => 4,
            ])->assertRedirect();

        $response = CsmResponse::firstOrFail();
        $this->assertSame(['Farmer'], $response->beneficiary_categories);
        $this->assertSame(['PWD'], $response->client_flags);
        $this->assertSame('1990-04-15', $response->birthdate->format('Y-m-d'));

        $this->get(route('csm.show', $response->id))
            ->assertOk()
            ->assertSee(route('csm.print', $response->id), false)
            ->assertSee('Original Client Satisfaction Measurement form with saved responses');
    }

    public function test_all_authenticated_staff_can_view_saved_responses()
    {
        $response = CsmResponse::create([
            'interventions' => ['Training'],
            'overall_rating' => 5,
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('csm.index'))
            ->assertOk()
            ->assertSee('CSM Responses')
            ->assertSee('Showing')
            ->assertSee('1–1</strong>', false)
            ->assertSee('<strong>1</strong> responses', false)
            ->assertSee('btn-view')
            ->assertSee('View Summary')
            ->assertDontSee('Beneficiary categories')
            ->assertSee(route('csm.summary'), false)
            ->assertSee('Training');

        $this->get(route('csm.summary'))
            ->assertOk()
            ->assertSee('CLIENT SATISFACTION MEASUREMENT')
            ->assertSee('Summary Report')
            ->assertSee('Print summary')
            ->assertSee('Beneficiary categories')
            ->assertSee('Client types')
            ->assertSee('Client flags')
            ->assertSee('Interventions')
            ->assertSee('SQD average ratings')
            ->assertDontSee('Date Recorded')
            ->assertDontSee('Client Satisfaction Responses');

        $this->actingAs(User::factory()->create())
            ->get(route('csm.show', $response->id))
            ->assertOk()
            ->assertSee(route('csm.print', $response->id), false)
            ->assertSee('Print exact form');
    }

    public function test_empty_csm_response_list_shows_a_helpful_next_step()
    {
        $this->actingAs(User::factory()->create())
            ->get(route('csm.index'))
            ->assertOk()
            ->assertSee('0 responses')
            ->assertSee('No CSM responses yet.')
            ->assertSee('Record Response')
            ->assertSee(route('csm.create'), false);
    }

    public function test_csm_summary_summarizes_responses_and_filters_by_recorded_date()
    {
        CsmResponse::create([
            'client_type' => 'Citizen',
            'beneficiary_categories' => ['Farmer'],
            'client_flags' => ['PWD'],
            'interventions' => ['Training', 'Others'],
            'overall_rating' => 4,
            'sqd1' => 5,
            'created_at' => '2026-01-15 12:00:00',
            'updated_at' => '2026-01-15 12:00:00',
        ]);
        CsmResponse::create([
            'client_type' => 'Business',
            'beneficiary_categories' => ['Fisher'],
            'client_flags' => [],
            'interventions' => ['Market Services'],
            'overall_rating' => 2,
            'sqd1' => 3,
            'created_at' => '2026-02-01 12:00:00',
            'updated_at' => '2026-02-01 12:00:00',
        ]);

        $staff = User::factory()->create();
        $filtered = $this->actingAs($staff)
            ->get(route('csm.summary', ['from' => '2026-01-01', 'to' => '2026-01-31']))
            ->assertOk()
            ->assertSee('CLIENT SATISFACTION MEASUREMENT')
            ->assertSee('Summary Report')
            ->assertSee('Print summary')
            ->assertSee('Beneficiary categories')
            ->assertSee('Client types')
            ->assertSee('Client flags')
            ->assertSee('Interventions')
            ->assertSee('SQD average ratings')
            ->assertDontSee('Date Recorded')
            ->assertDontSee('Client Satisfaction Responses');

        $summary = $filtered->viewData('summary');
        $this->assertSame(1, $summary['totalResponses']);
        $this->assertSame(1, $summary['beneficiaryCategories']['Farmer']);
        $this->assertSame(1, $summary['clientTypes']['Citizen']);
        $this->assertSame(1, $summary['clientFlags']['PWD']);
        $this->assertSame(1, $summary['interventions']['Training']);
        $this->assertSame(4.0, $summary['overallRatingAverage']);
        $this->assertSame(5.0, $summary['sqdAverages'][0]['average']);

        $allResponses = $this->get(route('csm.summary'))->assertOk()->viewData('summary');
        $this->assertSame(2, $allResponses['totalResponses']);
        $this->assertSame(3.0, $allResponses['overallRatingAverage']);

        $this->get(route('csm.summary', ['from' => '2026-02-01', 'to' => '2026-01-01']))
            ->assertSessionHasErrors('to');
    }

    public function test_print_route_uses_the_original_pdf_template_and_saved_responses()
    {
        $staff = User::factory()->create();
        $response = CsmResponse::create([
            'submitted_by' => $staff->id,
            'client_type' => 'Citizen',
            'client_first_name' => 'Ana',
            'interventions' => ['Training'],
            'overall_rating' => 5,
        ]);

        $printResponse = $this->actingAs($staff)
            ->get(route('csm.print', $response->id))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $pdf = $printResponse->getContent();
        $originalTemplate = file_get_contents(resource_path('csm/V2_Client-Satisfaction-Measurement-CSM-3-1-1.pdf'));
        $this->assertStringStartsWith($originalTemplate, $pdf);
        $this->assertStringContainsString('/MediaBox [0 0 612 936]', $pdf);
        $this->assertStringContainsString('/F23 ', $pdf);
        $this->assertStringContainsString('BT /F19 7.00 Tf', $pdf);
    }

    public function test_response_can_be_linked_to_an_active_receiving()
    {
        $supplier = Supplier::create(['name' => 'Example Cooperative']);
        $receiving = Receiving::create([
            'supplier_id' => $supplier->id,
            'received_date' => '2026-12-01',
            'terms' => 'consignment',
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('csm.store'), [
                'receiving_id' => $receiving->id,
                'interventions' => ['Production Support'],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('csm_responses', [
            'receiving_id' => $receiving->id,
        ]);
    }

    public function test_invalid_rating_and_unspecified_other_intervention_are_rejected()
    {
        $this->actingAs(User::factory()->create())
            ->post(route('csm.store'), [
                'interventions' => ['Others'],
                'overall_rating' => 5,
            ])
            ->assertSessionHasErrors(['intervention_other']);

        $this->post(route('csm.store'), [
                'interventions' => ['Training'],
                'overall_rating' => 6,
            ])
            ->assertSessionHasErrors(['overall_rating']);

        $this->assertSame(0, CsmResponse::count());
    }

    public function test_only_submitter_or_admin_can_edit_a_response()
    {
        $submitter = User::factory()->create();
        $response = CsmResponse::create([
            'submitted_by' => $submitter->id,
            'interventions' => ['Training'],
            'overall_rating' => 3,
            'suggestions' => 'Original suggestion',
            'client_first_name' => 'Name to clear',
        ]);
        $otherStaff = User::factory()->create();

        $this->actingAs($otherStaff)
            ->get(route('csm.edit', $response->id))
            ->assertForbidden();

        $this->put(route('csm.update', $response->id), [
            'interventions' => ['Market Services'],
            'overall_rating' => 5,
            'suggestions' => 'Corrected suggestion',
        ])->assertForbidden();

        $this->actingAs($submitter)
            ->get(route('csm.edit', $response->id))
            ->assertOk()
            ->assertSee('Edit CSM Response #' . $response->id)
            ->assertSee('Original suggestion');

        $this->put(route('csm.update', $response->id), [
            'interventions' => ['Market Services'],
            'overall_rating' => 5,
            'suggestions' => 'Corrected suggestion',
        ])->assertRedirect(route('csm.show', $response->id));

        $this->assertDatabaseHas('csm_responses', [
            'id' => $response->id,
            'overall_rating' => 5,
            'suggestions' => 'Corrected suggestion',
            'client_first_name' => null,
        ]);

        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();

        $this->actingAs($admin)
            ->get(route('csm.edit', $response->id))
            ->assertOk();
    }
}
