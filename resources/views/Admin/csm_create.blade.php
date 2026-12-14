@extends('layouts.admin_master')
@section('content')
@php $isEditing = isset($response); @endphp
<div class="card mb-4">
    <div class="card-header"><i class="fas fa-comment-alt mr-1"></i> {{ $isEditing ? 'Edit CSM Response #' . $response->id : 'Client Satisfaction Measurement' }}</div>
    <div class="card-body">
        @include('Admin.partials.messages')
        <div class="alert alert-info">
            Client information is optional. Only enter information the client chooses to provide.
            Saved responses and client details can be viewed by logged-in staff.
        </div>

        <form method="POST" action="{{ $isEditing ? route('csm.update', $response->id) : route('csm.store') }}">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif

            <h5>I. Client Information (optional)</h5>
            <div class="form-group">
                <label>Client type</label>
                @foreach (['Citizen', 'Business', 'Government'] as $clientType)
                    <label class="font-weight-normal mr-3">
                        <input type="radio" name="client_type" value="{{ $clientType }}" {{ old('client_type', $response->client_type ?? '') === $clientType ? 'checked' : '' }}>
                        {{ $clientType === 'Government' ? 'Government (Employee or another agency)' : $clientType }}
                    </label>
                @endforeach
                @error('client_type')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="form-group">
                <label>Beneficiary type</label>
                @foreach (['Individual', 'Group'] as $beneficiaryType)
                    <label class="font-weight-normal mr-3">
                        <input type="radio" name="beneficiary_type" value="{{ $beneficiaryType }}" {{ old('beneficiary_type', $response->beneficiary_type ?? '') === $beneficiaryType ? 'checked' : '' }}>
                        {{ $beneficiaryType }}
                    </label>
                @endforeach
                @error('beneficiary_type')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label>Individual beneficiary type</label>
                    <div>
                        @foreach (['Farmer', 'Fisher', 'AEW', 'Individual Others'] as $category)
                            <label class="font-weight-normal mr-2">
                                <input type="checkbox" name="beneficiary_categories[]" value="{{ $category }}" {{ in_array($category, old('beneficiary_categories', $response->beneficiary_categories ?? []), true) ? 'checked' : '' }}>
                                {{ $category === 'Individual Others' ? 'Others' : $category }}
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="form-group col-md-6">
                    <label>Group beneficiary type</label>
                    <div>
                        @foreach (['FCA', 'Cluster', 'LGU', 'School', 'Group Other'] as $category)
                            <label class="font-weight-normal mr-2">
                                <input type="checkbox" name="beneficiary_categories[]" value="{{ $category }}" {{ in_array($category, old('beneficiary_categories', $response->beneficiary_categories ?? []), true) ? 'checked' : '' }}>
                                {{ $category === 'Group Other' ? 'Other' : $category }}
                            </label>
                        @endforeach
                    </div>
                    @error('beneficiary_categories')<div class="text-danger small">{{ $message }}</div>@enderror
                    @error('beneficiary_categories.*')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="beneficiary_other">Other beneficiary type (if applicable)</label>
                    <input id="beneficiary_other" name="beneficiary_other" class="form-control" value="{{ old('beneficiary_other', $response->beneficiary_other ?? '') }}" maxlength="255">
                    @error('beneficiary_other')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-md-6">
                    <label for="registration_id">Registration ID No. (RSBSA/FFEDIS), if any</label>
                    <input id="registration_id" name="registration_id" class="form-control" value="{{ old('registration_id', $response->registration_id ?? '') }}" maxlength="255">
                    @error('registration_id')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="contact_number">Contact No.</label>
                    <input id="contact_number" name="contact_number" class="form-control" value="{{ old('contact_number', $response->contact_number ?? '') }}" maxlength="100">
                    @error('contact_number')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-md-6">
                    <label for="registered_group_name">Registered group name (for group beneficiary only)</label>
                    <input id="registered_group_name" name="registered_group_name" class="form-control" value="{{ old('registered_group_name', $response->registered_group_name ?? '') }}" maxlength="255">
                    @error('registered_group_name')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="form-group">
                <label>Additional group information: women members</label>
                @foreach (['le_50' => 'Less than or equal to 50%', 'gt_50' => 'More than 50%'] as $value => $label)
                    <label class="font-weight-normal mr-3">
                        <input type="radio" name="women_members_percentage" value="{{ $value }}" {{ old('women_members_percentage', $response->women_members_percentage ?? '') === $value ? 'checked' : '' }}>
                        {{ $label }}
                    </label>
                @endforeach
                @error('women_members_percentage')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="form-row">
                @foreach ([
                    'client_first_name' => 'First Name',
                    'client_middle_name' => 'Middle Name',
                    'client_last_name' => 'Last Name',
                    'name_extension' => 'Extension',
                ] as $field => $label)
                    <div class="form-group col-md-3">
                        <label for="{{ $field }}">{{ $label }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" class="form-control" value="{{ old($field, $response->$field ?? '') }}" maxlength="{{ $field === 'name_extension' ? 50 : 255 }}">
                        @error($field)<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                @endforeach
            </div>
            <div class="form-row">
                @foreach ([
                    'address_region' => 'Region',
                    'address_province' => 'Province',
                    'address_city_municipality' => 'City / Municipality',
                    'address_barangay' => 'Barangay',
                    'address_street_purok' => 'Street / Purok',
                ] as $field => $label)
                    <div class="form-group col-md">
                        <label for="{{ $field }}">{{ $label }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" class="form-control" value="{{ old($field, $response->$field ?? '') }}" maxlength="255">
                        @error($field)<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                @endforeach
            </div>
            <div class="form-row align-items-center">
                <div class="form-group col-md-2">
                    <label>Sex</label><br>
                    @foreach (['M', 'F'] as $sex)
                        <label class="font-weight-normal mr-2">
                            <input type="radio" name="sex" value="{{ $sex }}" {{ old('sex', $response->sex ?? '') === $sex ? 'checked' : '' }}>
                            {{ $sex }}
                        </label>
                    @endforeach
                    @error('sex')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-md-3">
                    <label for="birthdate">Birthdate</label>
                    <input type="date" id="birthdate" name="birthdate" class="form-control" value="{{ old('birthdate', isset($response) && $response->birthdate ? $response->birthdate->format('Y-m-d') : '') }}">
                    @error('birthdate')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-md-7">
                    <label>Check if applicable</label><br>
                    @foreach ($clientFlags as $flag)
                        <label class="font-weight-normal mr-2">
                            <input type="checkbox" name="client_flags[]" value="{{ $flag }}" {{ in_array($flag, old('client_flags', $response->client_flags ?? []), true) ? 'checked' : '' }}>
                            {{ $flag }}
                        </label>
                    @endforeach
                    @error('client_flags')<div class="text-danger small">{{ $message }}</div>@enderror
                    @error('client_flags.*')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
            </div>

            <hr>
            <h5>Intervention / Service Received</h5>
            <div class="form-group">
                <label>Service type (select all that apply)</label>
                <div class="row">
                    @foreach ($interventions as $intervention)
                        <div class="col-md-4">
                            <label class="font-weight-normal">
                                <input type="checkbox" name="interventions[]" value="{{ $intervention }}" {{ in_array($intervention, old('interventions', $response->interventions ?? []), true) ? 'checked' : '' }}>
                                {{ $intervention }}
                            </label>
                        </div>
                    @endforeach
                </div>
                @error('interventions')<div class="text-danger small">{{ $message }}</div>@enderror
                @error('interventions.*')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="intervention_other">If Other, specify</label>
                    <input id="intervention_other" name="intervention_other" class="form-control" value="{{ old('intervention_other', $response->intervention_other ?? '') }}" maxlength="255">
                    @error('intervention_other')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-md-4">
                    <label for="quantity">Quantity</label>
                    <input id="quantity" name="quantity" class="form-control" value="{{ old('quantity', $response->quantity ?? '') }}" maxlength="100">
                    @error('quantity')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-md-4">
                    <label for="receiving_id">Related receiving record (optional)</label>
                    <select id="receiving_id" name="receiving_id" class="form-control">
                        <option value="">No link</option>
                        @foreach ($receivings as $receiving)
                            <option value="{{ $receiving->id }}" {{ (string) old('receiving_id', $response->receiving_id ?? '') === (string) $receiving->id ? 'selected' : '' }}>
                                {{ $receiving->received_date }} &middot; {{ optional($receiving->supplier)->name }} &middot; {{ $receiving->paper_ref ?: '#' . $receiving->id }}
                            </option>
                        @endforeach
                    </select>
                    @error('receiving_id')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="form-group">
                <label for="intervention_details">Intervention details</label>
                <textarea id="intervention_details" name="intervention_details" class="form-control" rows="2" maxlength="2000">{{ old('intervention_details', $response->intervention_details ?? '') }}</textarea>
                @error('intervention_details')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>

            <hr>
            <h5>Citizen's Charter</h5>
            <div class="form-group">
                <label for="cc1">CC1. Which best describes your awareness of a Citizen's Charter?</label>
                <select id="cc1" name="cc1" class="form-control">
                    <option value="">Not answered</option>
                    <option value="1" {{ old('cc1', $response->cc1 ?? '') == '1' ? 'selected' : '' }}>1. I know what a CC is and I saw this office's CC.</option>
                    <option value="2" {{ old('cc1', $response->cc1 ?? '') == '2' ? 'selected' : '' }}>2. I know what a CC is but I did not see this office's CC.</option>
                    <option value="3" {{ old('cc1', $response->cc1 ?? '') == '3' ? 'selected' : '' }}>3. I learned of the CC only when I saw this office's CC.</option>
                    <option value="4" {{ old('cc1', $response->cc1 ?? '') == '4' ? 'selected' : '' }}>4. I do not know what a CC is and did not see one.</option>
                </select>
                @error('cc1')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="cc2">CC2. If aware, how easy was the CC to see?</label>
                    <select id="cc2" name="cc2" class="form-control">
                        <option value="">Not answered</option>
                        <option value="1" {{ old('cc2', $response->cc2 ?? '') == '1' ? 'selected' : '' }}>1. Easy to see</option>
                        <option value="2" {{ old('cc2', $response->cc2 ?? '') == '2' ? 'selected' : '' }}>2. Somewhat easy to see</option>
                        <option value="3" {{ old('cc2', $response->cc2 ?? '') == '3' ? 'selected' : '' }}>3. Difficult to see</option>
                        <option value="4" {{ old('cc2', $response->cc2 ?? '') == '4' ? 'selected' : '' }}>4. Not visible at all</option>
                        <option value="5" {{ old('cc2', $response->cc2 ?? '') == '5' ? 'selected' : '' }}>5. N/A</option>
                    </select>
                    @error('cc2')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="form-group col-md-6">
                    <label for="cc3">CC3. How much did the CC help with the transaction?</label>
                    <select id="cc3" name="cc3" class="form-control">
                        <option value="">Not answered</option>
                        <option value="1" {{ old('cc3', $response->cc3 ?? '') == '1' ? 'selected' : '' }}>1. Helped very much</option>
                        <option value="2" {{ old('cc3', $response->cc3 ?? '') == '2' ? 'selected' : '' }}>2. Somewhat helped</option>
                        <option value="3" {{ old('cc3', $response->cc3 ?? '') == '3' ? 'selected' : '' }}>3. Did not help</option>
                        <option value="4" {{ old('cc3', $response->cc3 ?? '') == '4' ? 'selected' : '' }}>4. N/A</option>
                    </select>
                    @error('cc3')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
            </div>
            <small class="form-text text-muted mb-3">If CC1 is answer 4, select N/A for CC2 and CC3.</small>

            <hr>
            <h5>Client Satisfaction Measurement</h5>
            <p class="text-muted">Leave a rating blank if the question does not apply or the client chooses not to answer. For SQD5, leave it blank if the service was free.</p>
            @php
                $ratingQuestions = [
                    'overall_rating' => 'OVERALL. I am satisfied with the service/intervention received from the DA.',
                    'sqd1' => 'SQD1. I spent a reasonable amount of time to get the service/intervention needed or requested.',
                    'sqd2' => 'SQD2. The service/intervention received is what I needed and what was promised, following DA procedures.',
                    'sqd3' => 'SQD3. The DA office can be easily approached and contacted, so I easily accessed and received the service/intervention.',
                    'sqd4' => 'SQD4. I was informed about usage, benefits, and expected results, and staff listened to my feedback.',
                    'sqd5' => 'SQD5. I paid a reasonable amount of fees for the service/intervention (leave blank if free).',
                    'sqd6' => 'SQD6. I feel the DA was fair to everyone in providing the service/intervention.',
                    'sqd7' => 'SQD7. DA staff treated me courteously and were helpful when I asked for help.',
                    'sqd8' => 'SQD8. I got what I needed from DA, or a denial was sufficiently explained.',
                    'tdd1' => 'TDD1. I received the service/intervention in time for its purpose.',
                ];
                $ratingLabels = [1 => 'Strongly Disagree', 2 => 'Disagree', 3 => 'Neutral', 4 => 'Agree', 5 => 'Strongly Agree'];
            @endphp
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr><th>Question</th>@foreach ($ratingLabels as $value => $label)<th class="text-center">{{ $value }}<br><small>{{ $label }}</small></th>@endforeach</tr>
                    </thead>
                    <tbody>
                        @foreach ($ratingQuestions as $field => $question)
                            <tr>
                                <td>{{ $question }}</td>
                                @foreach ($ratingLabels as $value => $label)
                                    <td class="text-center">
                                        <input type="radio" name="{{ $field }}" value="{{ $value }}" aria-label="{{ $label }}" {{ old($field, $response->$field ?? '') == $value ? 'checked' : '' }}>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @foreach (array_keys($ratingQuestions) as $field)
                @error($field)<div class="text-danger small">{{ $message }}</div>@enderror
            @endforeach

            <div class="form-group">
                <label for="suggestions">Suggestions on how we can further improve our services</label>
                <textarea id="suggestions" name="suggestions" class="form-control" rows="4" maxlength="3000">{{ old('suggestions', $response->suggestions ?? '') }}</textarea>
                @error('suggestions')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>

            <button type="submit" class="btn btn-success">{{ $isEditing ? 'Update CSM Response' : 'Save CSM Response' }}</button>
            <a href="{{ route('csm.index') }}" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>
@endsection
