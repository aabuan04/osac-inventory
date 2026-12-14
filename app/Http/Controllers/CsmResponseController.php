<?php

namespace App\Http\Controllers;

use App\Models\CsmResponse;
use App\Models\Receiving;
use App\Services\CsmPdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CsmResponseController extends Controller
{
    private $interventions = [
        'Production Support',
        'Training',
        'Market Services',
        'Irrigation Services',
        'Equipment/Machinery/Facility',
        'Others',
    ];

    private $beneficiaryCategories = [
        'Farmer',
        'Fisher',
        'AEW',
        'Individual Others',
        'FCA',
        'Cluster',
        'LGU',
        'School',
        'Group Other',
    ];

    private $clientFlags = ['ARB', "IP's", 'PWD', "4P's"];

    public function index()
    {
        $responses = CsmResponse::with('receiving.supplier', 'submitter')
            ->latest()
            ->paginate(25);

        return view('Admin.csm_index', compact('responses'));
    }

    public function create()
    {
        $receivings = $this->receivingOptions();
        $interventions = $this->interventions;
        $beneficiaryCategories = $this->beneficiaryCategories;
        $clientFlags = $this->clientFlags;

        return view('Admin.csm_create', compact('receivings', 'interventions', 'beneficiaryCategories', 'clientFlags'));
    }

    public function store(Request $request)
    {
        $validated = $this->validatedResponse($request);

        $validated['submitted_by'] = $request->user()->id;
        $response = CsmResponse::create($validated);

        return redirect()->route('csm.show', $response->id)
            ->with('success', 'CSM response saved.');
    }

    public function edit($id)
    {
        $response = CsmResponse::findOrFail($id);
        $this->authorizeEdit($response);
        $receivings = $this->receivingOptions($response->receiving_id);
        $interventions = $this->interventions;
        $beneficiaryCategories = $this->beneficiaryCategories;
        $clientFlags = $this->clientFlags;

        return view('Admin.csm_create', compact('receivings', 'interventions', 'beneficiaryCategories', 'clientFlags', 'response'));
    }

    public function update(Request $request, $id)
    {
        $response = CsmResponse::findOrFail($id);
        $this->authorizeEdit($response);
        $validated = $this->validatedResponse($request);

        $response->update($validated);

        return redirect()->route('csm.show', $response->id)
            ->with('success', 'CSM response updated.');
    }

    public function show($id)
    {
        $response = CsmResponse::with('receiving.supplier', 'submitter')->findOrFail($id);

        return view('Admin.csm_show', compact('response'));
    }

    public function printForm($id)
    {
        $response = CsmResponse::findOrFail($id);
        $pdf = app(CsmPdfRenderer::class)->render($response);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="csm-response-' . $response->id . '.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function validatedResponse(Request $request)
    {
        $validated = $request->validate([
            'client_type' => ['nullable', Rule::in(['Citizen', 'Business', 'Government'])],
            'beneficiary_type' => ['nullable', Rule::in(['Individual', 'Group'])],
            'beneficiary_categories' => 'nullable|array',
            'beneficiary_categories.*' => ['required', Rule::in($this->beneficiaryCategories)],
            'beneficiary_other' => 'nullable|string|max:255',
            'registration_id' => 'nullable|string|max:255',
            'contact_number' => 'nullable|string|max:100',
            'registered_group_name' => 'nullable|string|max:255',
            'women_members_percentage' => ['nullable', Rule::in(['le_50', 'gt_50'])],
            'client_first_name' => 'nullable|string|max:255',
            'client_middle_name' => 'nullable|string|max:255',
            'client_last_name' => 'nullable|string|max:255',
            'name_extension' => 'nullable|string|max:50',
            'address_region' => 'nullable|string|max:255',
            'address_province' => 'nullable|string|max:255',
            'address_city_municipality' => 'nullable|string|max:255',
            'address_barangay' => 'nullable|string|max:255',
            'address_street_purok' => 'nullable|string|max:255',
            'sex' => ['nullable', Rule::in(['M', 'F'])],
            'birthdate' => 'nullable|date|before_or_equal:today',
            'client_flags' => 'nullable|array',
            'client_flags.*' => ['required', Rule::in($this->clientFlags)],
            'receiving_id' => 'nullable|integer|exists:receivings,id',
            'interventions' => 'required|array|min:1',
            'interventions.*' => ['required', Rule::in($this->interventions)],
            'intervention_other' => 'nullable|string|max:255',
            'quantity' => 'nullable|string|max:100',
            'intervention_details' => 'nullable|string|max:2000',
            'cc1' => 'nullable|integer|between:1,4',
            'cc2' => 'nullable|integer|between:1,5',
            'cc3' => 'nullable|integer|between:1,4',
            'overall_rating' => 'nullable|integer|between:1,5',
            'sqd1' => 'nullable|integer|between:1,5',
            'sqd2' => 'nullable|integer|between:1,5',
            'sqd3' => 'nullable|integer|between:1,5',
            'sqd4' => 'nullable|integer|between:1,5',
            'sqd5' => 'nullable|integer|between:1,5',
            'sqd6' => 'nullable|integer|between:1,5',
            'sqd7' => 'nullable|integer|between:1,5',
            'sqd8' => 'nullable|integer|between:1,5',
            'tdd1' => 'nullable|integer|between:1,5',
            'suggestions' => 'nullable|string|max:3000',
        ]);

        if (in_array('Others', $validated['interventions'], true) && trim($validated['intervention_other'] ?? '') === '') {
            throw ValidationException::withMessages([
                'intervention_other' => 'Please describe the other intervention.',
            ]);
        }

        foreach ([
            'client_type',
            'beneficiary_type',
            'beneficiary_other',
            'registration_id',
            'contact_number',
            'registered_group_name',
            'women_members_percentage',
            'client_first_name',
            'client_middle_name',
            'client_last_name',
            'name_extension',
            'address_region',
            'address_province',
            'address_city_municipality',
            'address_barangay',
            'address_street_purok',
            'sex',
            'birthdate',
            'intervention_other',
            'quantity',
            'intervention_details',
            'cc1',
            'cc2',
            'cc3',
            'overall_rating',
            'sqd1',
            'sqd2',
            'sqd3',
            'sqd4',
            'sqd5',
            'sqd6',
            'sqd7',
            'sqd8',
            'tdd1',
            'suggestions',
        ] as $field) {
            $validated[$field] = $validated[$field] ?? null;
        }

        $validated['beneficiary_categories'] = $validated['beneficiary_categories'] ?? [];
        $validated['client_flags'] = $validated['client_flags'] ?? [];

        return $validated;
    }

    private function receivingOptions($currentId = null)
    {
        return Receiving::with('supplier')
            ->where(function ($query) use ($currentId) {
                $query->where('status', 'active');
                if ($currentId) {
                    $query->orWhere('id', $currentId);
                }
            })
            ->orderByDesc('received_date')
            ->orderByDesc('id')
            ->get();
    }

    private function authorizeEdit(CsmResponse $response)
    {
        abort_unless(
            auth()->user()->is_admin || (int) $response->submitted_by === (int) auth()->id(),
            403
        );
    }
}
