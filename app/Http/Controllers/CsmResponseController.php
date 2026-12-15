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

    private $clientTypes = ['Citizen', 'Business', 'Government'];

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

    public function index(Request $request)
    {
        $filters = $this->dateRange($request);
        $responses = $this->filteredResponses($filters)
            ->with('receiving.supplier', 'submitter')
            ->latest()
            ->paginate(25)
            ->appends($filters);

        return view('Admin.csm_index', compact('responses') + $filters);
    }

    public function summary(Request $request)
    {
        $filters = $this->dateRange($request);
        $summaryResponses = $this->filteredResponses($filters)->get([
            'beneficiary_categories',
            'client_type',
            'client_flags',
            'interventions',
            'overall_rating',
            'sqd1',
            'sqd2',
            'sqd3',
            'sqd4',
            'sqd5',
            'sqd6',
            'sqd7',
            'sqd8',
        ]);
        $summary = $this->summarize($summaryResponses);

        return view('Admin.csm_summary', compact('summary') + $filters);
    }

    public function create()
    {
        $receivings = $this->receivingOptions();
        $interventions = $this->interventions;
        $clientTypes = $this->clientTypes;
        $beneficiaryCategories = $this->beneficiaryCategories;
        $clientFlags = $this->clientFlags;

        return view('Admin.csm_create', compact('receivings', 'interventions', 'clientTypes', 'beneficiaryCategories', 'clientFlags'));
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
        $clientTypes = $this->clientTypes;
        $beneficiaryCategories = $this->beneficiaryCategories;
        $clientFlags = $this->clientFlags;

        return view('Admin.csm_create', compact('receivings', 'interventions', 'clientTypes', 'beneficiaryCategories', 'clientFlags', 'response'));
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
            'client_type' => ['nullable', Rule::in($this->clientTypes)],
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

    private function dateRange(Request $request)
    {
        $filters = $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
        ]);
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;

        if ($from && $to && $to < $from) {
            throw ValidationException::withMessages([
                'to' => 'The end date must be on or after the start date.',
            ]);
        }

        return compact('from', 'to');
    }

    private function filteredResponses(array $filters)
    {
        return CsmResponse::query()
            ->when($filters['from'], function ($query, $from) {
                $query->whereDate('created_at', '>=', $from);
            })
            ->when($filters['to'], function ($query, $to) {
                $query->whereDate('created_at', '<=', $to);
            });
    }

    private function summarize($responses)
    {
        $summary = [
            'totalResponses' => $responses->count(),
            'beneficiaryCategories' => array_fill_keys($this->beneficiaryCategories, 0) + ['Unspecified' => 0, 'Other / unlisted' => 0],
            'clientTypes' => array_fill_keys($this->clientTypes, 0) + ['Unspecified' => 0, 'Other / unlisted' => 0],
            'clientFlags' => array_fill_keys($this->clientFlags, 0) + ['Unspecified' => 0, 'Other / unlisted' => 0],
            'interventions' => array_fill_keys($this->interventions, 0) + ['Unspecified' => 0, 'Other / unlisted' => 0],
            'overallRatingAverage' => null,
            'overallRatingCount' => 0,
            'sqdAverages' => [],
        ];
        $ratingTotals = ['overall' => 0];
        $ratingCounts = ['overall' => 0];
        for ($i = 1; $i <= 8; $i++) {
            $ratingTotals['sqd' . $i] = 0;
            $ratingCounts['sqd' . $i] = 0;
        }

        foreach ($responses as $response) {
            $this->countSelections($summary['beneficiaryCategories'], $response->beneficiary_categories);
            $this->countSingleSelection($summary['clientTypes'], $response->client_type);
            $this->countSelections($summary['clientFlags'], $response->client_flags);
            $this->countSelections($summary['interventions'], $response->interventions);

            if ($response->overall_rating !== null) {
                $ratingTotals['overall'] += (int) $response->overall_rating;
                $ratingCounts['overall']++;
            }

            for ($i = 1; $i <= 8; $i++) {
                $field = 'sqd' . $i;
                if ($response->$field !== null) {
                    $ratingTotals[$field] += (int) $response->$field;
                    $ratingCounts[$field]++;
                }
            }
        }

        if ($ratingCounts['overall'] > 0) {
            $summary['overallRatingAverage'] = round($ratingTotals['overall'] / $ratingCounts['overall'], 2);
        }
        $summary['overallRatingCount'] = $ratingCounts['overall'];

        for ($i = 1; $i <= 8; $i++) {
            $field = 'sqd' . $i;
            $summary['sqdAverages'][] = [
                'label' => 'SQD' . $i,
                'average' => $ratingCounts[$field] > 0
                    ? round($ratingTotals[$field] / $ratingCounts[$field], 2)
                    : null,
                'count' => $ratingCounts[$field],
            ];
        }

        return $summary;
    }

    private function countSelections(array &$counts, $selections)
    {
        $selections = is_array($selections) ? array_unique($selections) : [];
        if (!$selections) {
            $counts['Unspecified']++;
            return;
        }

        foreach ($selections as $selection) {
            $key = array_key_exists($selection, $counts) ? $selection : 'Other / unlisted';
            $counts[$key]++;
        }
    }

    private function countSingleSelection(array &$counts, $selection)
    {
        $key = $selection === null || $selection === ''
            ? 'Unspecified'
            : (array_key_exists($selection, $counts) ? $selection : 'Other / unlisted');
        $counts[$key]++;
    }

    private function authorizeEdit(CsmResponse $response)
    {
        abort_unless(
            auth()->user()->is_admin || (int) $response->submitted_by === (int) auth()->id(),
            403
        );
    }
}
