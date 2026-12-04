<x-layouts.app title="Employee Management">
    @php
        $advancedActive = request()->filled('employment_status')
            || request('sort', 'created_at') !== 'created_at'
            || request('direction', 'desc') !== 'desc';
        $hasFilters = request()->anyFilled(['q', 'branch_id', 'department_id', 'account_status']) || $advancedActive;
    @endphp

    <div class="employee-directory">
        <x-page-header title="Employee Management" description="Manage your people, work assignments, and account access.">
            <x-button :href="route('hr.employees.create')"><x-icon name="plus" />Register employee</x-button>
        </x-page-header>

        <search class="card directory-filters" aria-label="Employee filters">
            <form method="GET" action="{{ route('hr.employees.index') }}">
                <div class="directory-filter-grid">
                    <div class="form-group">
                        <label for="q" class="field-label">Search employees</label>
                        <div class="directory-search">
                            <x-icon name="search" />
                            <input type="search" id="q" name="q" class="field" value="{{ old('q', request('q')) }}" placeholder="Number, name or work email" maxlength="100" @error('q') aria-invalid="true" aria-describedby="q-error" @enderror>
                        </div>
                        @error('q')<p class="field-error" id="q-error">{{ $message }}</p>@enderror
                    </div>
                    <x-select name="branch_id" label="Branch" :options="$branches" :value="request('branch_id')" placeholder="All branches" />
                    <x-select name="department_id" label="Department" :options="$departments" :value="request('department_id')" placeholder="All departments" />
                    <x-select name="account_status" label="Account" :options="['active' => 'Active', 'pending_activation' => 'Pending activation', 'deactivated' => 'Deactivated']" :value="request('account_status')" placeholder="All accounts" />
                </div>

                <div class="directory-filter-footer">
                    <details class="directory-more" @if($advancedActive) open @endif>
                        <summary><x-icon name="down" /><span>More filters</span>@if($advancedActive)<x-badge tone="blue">Applied</x-badge>@endif</summary>
                        <div class="filter-details-fields">
                            <x-select name="employment_status" label="Employment" :options="['active' => 'Active', 'inactive' => 'Inactive']" :value="request('employment_status')" placeholder="All employment" />
                            <x-select name="sort" label="Sort by" :options="['created_at' => 'Created', 'employee_number' => 'Employee number', 'last_name' => 'Last name']" :value="request('sort', 'created_at')" :placeholder="null" />
                            <x-select name="direction" label="Order" :options="['desc' => 'Descending', 'asc' => 'Ascending']" :value="request('direction', 'desc')" :placeholder="null" />
                        </div>
                    </details>
                    <div class="directory-filter-actions flex flex-wrap items-center gap-2">
                        <x-button type="submit"><x-icon name="filter" />Apply filters</x-button>
                        <a class="directory-action" href="{{ route('hr.employees.index') }}"><x-icon name="reset" />Reset</a>
                    </div>
                </div>
            </form>
        </search>

        <section class="directory-summary" aria-label="Organization-wide workforce totals">
            <dl class="directory-metrics">
                @foreach([
                    ['Total Employees', $workforce['employees'], 'users', false],
                    ['Active Employees', $workforce['active'], 'check', true],
                    ['Departments', $workforce['departments'], 'building', false],
                    ['Branches', $workforce['branches'], 'pin', true],
                ] as [$label, $value, $icon, $teal])
                    <div @class(['card directory-metric', 'directory-metric-teal' => $teal])>
                        <dt><span class="directory-metric-icon" aria-hidden="true"><x-icon :name="$icon" /></span>{{ $label }}</dt>
                        <dd>{{ number_format($value) }}</dd>
                    </div>
                @endforeach
            </dl>
            <p class="directory-scope">Organization-wide totals · Active departments and branches</p>
        </section>

        <section class="card directory-results" aria-label="Employee results">
            @if($employees->isNotEmpty())
                <p class="directory-table-hint">Scroll the table to see all columns and actions.</p>
                <x-table :columns="['Employee', 'Department', 'Position', 'Assigned branch', 'Employment', 'Account', 'Actions']" caption="Employee directory">
                    @foreach($employees as $employee)
                        <tr>
                            <th scope="row">
                                <div class="directory-identity">
                                    <x-user-avatar :user="$employee->user" class="directory-avatar" aria-hidden="true" />
                                    <div class="directory-person">
                                        <a href="{{ route('hr.employees.show', $employee) }}">{{ $employee->full_name }}</a>
                                        <span>#{{ $employee->employee_number }}</span>
                                        <span class="directory-email"><x-icon name="mail" />{{ $employee->work_email }}</span>
                                    </div>
                                </div>
                            </th>
                            <td>{{ $employee->department?->department_name ?? 'Unassigned' }}</td>
                            <td>{{ $employee->position_title }}</td>
                            <td>{{ $employee->currentAssignment?->branch?->branch_name ?? 'Unassigned' }}</td>
                            <td><x-state :value="$employee->employment_status" /></td>
                            <td>
                                @if($employee->user->account_status === 'deactivated')
                                    <x-badge tone="danger">Deactivated</x-badge>
                                @else
                                    <x-state :value="$employee->user->account_status" />
                                @endif
                            </td>
                            <td>
                                <div class="directory-row-actions">
                                    <a class="directory-action" href="{{ route('hr.employees.show', $employee) }}"><x-icon name="eye" />View Profile</a>
                                    <a class="directory-action" href="{{ route('hr.employees.edit', $employee) }}"><x-icon name="pencil" />Edit</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            @elseif($employees->total() > 0)
                <x-empty-state title="No employees on this page" description="Return to page one to see matching employees." icon="users">
                    <a class="directory-action" href="{{ $employees->url(1) }}">Go to page one</a>
                </x-empty-state>
            @elseif($hasFilters)
                <x-empty-state title="No employees match your current filters." description="Adjust your search or clear the filters to see more employees." icon="users">
                    <a class="directory-action" href="{{ route('hr.employees.index') }}">Reset filters</a>
                </x-empty-state>
            @else
                <x-empty-state title="No employees yet" description="Register an employee to start building the directory." icon="users" />
            @endif

            @if($employees->hasPages())
                <div class="card-body directory-pagination">{{ $employees->links() }}</div>
            @elseif($employees->isNotEmpty())
                <p class="directory-result-count">Showing {{ $employees->firstItem() }}–{{ $employees->lastItem() }} of {{ number_format($employees->total()) }} employees</p>
            @endif
        </section>
    </div>
</x-layouts.app>
