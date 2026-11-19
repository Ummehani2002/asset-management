@extends('layouts.app')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h2 class="mb-0">New Budget Expense</h2>
    </div>

    <div id="flash-placeholder">
        @if(session('success'))
            <div class="alert alert-success d-flex align-items-center flex-wrap gap-2">
                <span>{{ session('success') }}</span>
                @if(session('print_url'))
                    <a href="{{ session('print_url') }}" target="_blank" class="btn btn-sm btn-outline-light ms-2">
                        <i class="bi bi-printer me-1"></i>Print this expense
                    </a>
                @endif
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
    </div>

    <form id="expenseForm" method="POST" action="{{ route('budget-expenses.store') }}" autocomplete="off">
        @csrf
        
        <div class="row">
            <div class="col-md-4 mb-3">
                <label for="entity_id">Entity</label>
                <select id="entity_id" name="entity_id" class="form-control" required>
                    <option value="">Select Entity</option>
                    @foreach($entities as $entity)
                        <option value="{{ $entity->id }}">{{ $entity->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4 mb-3">
                <label for="expense_type">Expense Type <span class="text-muted">(select first)</span></label>
                <select id="expense_type" name="expense_type" class="form-control" required>
                    <option value="">Select Type</option>
                    <option value="Maintenance">Maintenance</option>
                    <option value="Capex Software">Capex Software</option>
                    <option value="Capex Hardware">Capex Hardware</option>
                    <option value="Subscription">Subscription</option>
                    <option value="Network">Network</option>
                </select>
            </div>

            <div class="col-md-4 mb-3">
                <label for="cost_head">Cost Head <span class="text-muted">(then select; budget/cost shown below)</span></label>
                <select name="cost_head" id="cost_head" class="form-control" required>
                    <option value="">Select Expense Type first</option>
                </select>
            </div>
        </div>

        <div class="card mt-3 mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <h5 class="mb-0">Budget (cost) for selected cost head</h5>
                    <button type="button" id="deleteBudgetBtn" class="btn btn-sm btn-outline-danger d-none" onclick="document.getElementById('deleteBudgetForm').submit();">
                        <i class="bi bi-trash me-1"></i>Delete this budget
                    </button>
                </div>
                <div class="row mt-2">
                    <div class="col-md-3">
                        <p>Budget Amount: <span id="budget_amount" class="fw-bold">0</span></p>
                    </div>
                    <div class="col-md-3">
                        <p>Total Expenses: <span id="total_expenses" class="fw-bold">0</span></p>
                    </div>
                    <div class="col-md-3">
                        <p>New Expense: <span id="new_expense" class="fw-bold">0</span></p>
                    </div>
                    <div class="col-md-3">
                        <p>Available Balance: <span id="available_balance" class="fw-bold">0</span></p>
                    </div>
                </div>
            </div>
        </div>

        <input type="hidden" id="entity_budget_id" name="entity_budget_id">

        <div class="mb-3 d-flex flex-wrap gap-4">
            <label class="d-flex align-items-center gap-2 mb-0">
                <input type="checkbox" id="apply_vat" name="apply_vat" value="1" class="form-check-input">
                <span>Apply VAT</span>
            </label>
            <label class="d-flex align-items-center gap-2 mb-0" id="ksa_company_wrap" style="display: none;">
                <input type="checkbox" id="is_contracting" name="is_contracting" value="1" class="form-check-input">
                <span>KSA company (15% VAT)</span>
            </label>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">Expense Lines</h5>
            <button type="button" id="addLineBtn" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-plus-circle me-1"></i>Add Line
            </button>
        </div>

        <div class="table-responsive mb-3">
            <table class="table table-bordered align-middle mb-0" id="expenseLinesTable">
                <thead>
                    <tr>
                        <th style="min-width: 180px;">Amount (before VAT)</th>
                        <th style="min-width: 120px;">Quantity</th>
                        <th style="min-width: 170px;">Expense Date</th>
                        <th>Description</th>
                        <th style="width: 80px;">Action</th>
                    </tr>
                </thead>
                <tbody id="expense-lines-body">
                    <tr class="expense-line-row">
                        <td>
                            <input type="number" step="0.01" min="0" name="line_items[0][expense_amount]" class="form-control expense-amount" required placeholder="Amount excluding VAT">
                        </td>
                        <td>
                            <input type="number" min="1" step="1" name="line_items[0][quantity]" class="form-control expense-quantity" required value="1">
                        </td>
                        <td>
                            <input type="date" name="line_items[0][expense_date]" class="form-control expense-date" required value="{{ date('Y-m-d') }}">
                        </td>
                        <td>
                            <textarea name="line_items[0][description]" class="form-control expense-description" rows="1" placeholder="Description"></textarea>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-danger remove-line-btn" disabled>
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="row mb-3">
            <div class="col-md-4">
                <p class="mb-0"><strong>VAT (<span id="vat_percent_label">5</span>%):</strong> <span id="vat_amount_preview">0.00</span></p>
            </div>
            <div class="col-md-4">
                <p class="mb-0"><strong>Total (deducted from balance):</strong> <span id="total_with_vat_preview">0.00</span></p>
            </div>
        </div>

        <div class="mb-3">
            <label for="description">Description</label>
            <textarea id="description" name="description" class="form-control"></textarea>
        </div>

        <div class="no-print">
            <button type="submit" class="btn btn-primary">Save Expense</button>
            <button type="button" class="btn btn-secondary ms-2" onclick="resetForm(this)">
                <i class="bi bi-x-circle me-2"></i>Cancel
            </button>
        </div>
    </form>

    <form id="deleteBudgetForm" action="" method="POST" class="d-none" onsubmit="return confirm('Delete this budget? All expenses under it will also be removed.');">
        @csrf
        @method('DELETE')
    </form>

    <div class="mt-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <h4 class="mb-0">Recent Expenses</h4>
            <a href="#" id="viewHistoryLink" class="btn btn-sm btn-outline-primary" style="display: none;"><i class="bi bi-clock-history me-1"></i>View history</a>
        </div>
        <table class="table table-striped" id="expenses_table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Entity</th>
                    <th>Cost Head</th>
                    <th>Expense Type</th>
                    <th>Amount (incl. VAT)</th>
                    <th>Description</th>
                    <th>Balance After</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const costHeadsWithTypes = @json($costHeadsWithTypes ?? []);
    // Build map: expense type -> list of cost head names (for filtering Cost Head by Expense Type)
    const costHeadsByExpenseType = {};
    Object.entries(costHeadsWithTypes).forEach(function(entry) {
        const name = entry[0], type = entry[1];
        if (!costHeadsByExpenseType[type]) costHeadsByExpenseType[type] = [];
        costHeadsByExpenseType[type].push(name);
    });
    const entitySelect = document.getElementById('entity_id');
    const costHeadSelect = document.getElementById('cost_head');
    const expenseTypeSelect = document.getElementById('expense_type');
    const expenseLinesBody = document.getElementById('expense-lines-body');
    const addLineBtn = document.getElementById('addLineBtn');
    const entityBudgetId = document.getElementById('entity_budget_id');
    const budgetAmountEl = document.getElementById('budget_amount');
    const totalExpensesEl = document.getElementById('total_expenses');
    const availableBalanceEl = document.getElementById('available_balance');
    const newExpenseEl = document.getElementById('new_expense');
    const tbody = document.querySelector('#expenses_table tbody');
    const form = document.getElementById('expenseForm');
    const applyVatCheck = document.getElementById('apply_vat');
    const isContractingCheck = document.getElementById('is_contracting');
    const ksaCompanyWrap = document.getElementById('ksa_company_wrap');
    const vatPercentLabel = document.getElementById('vat_percent_label');
    const vatAmountPreview = document.getElementById('vat_amount_preview');
    const totalWithVatPreview = document.getElementById('total_with_vat_preview');
    const detailsUrl = "{{ route('budget-expenses.get-details') }}";
    const flashPlaceholder = document.getElementById('flash-placeholder');
    const savedExpenseFromSession = @json(session('saved_expense'));
    const savedPrintUrlFromSession = @json(session('print_url'));

    function renderFlash(message, type = 'success', printUrl = null) {
        let html = `<div class="alert alert-${type}">${message}`;
        if (printUrl) {
            html += ` <a href="${printUrl}" target="_blank" class="btn btn-sm btn-outline-light ms-3"><i class="bi bi-printer me-1"></i>Print</a>`;
        }
        html += '</div>';
        flashPlaceholder.innerHTML = html;
        setTimeout(() => flashPlaceholder.innerHTML = '', 8000);
    }

    const viewHistoryLink = document.getElementById('viewHistoryLink');
    const historyBaseUrl = "{{ route('budget-expenses.history') }}";
    function updateViewHistoryLink() {
        const entity_id = entitySelect.value;
        const cost_head = costHeadSelect.value;
        const expense_type = expenseTypeSelect.value;
        if (entity_id && cost_head && expense_type) {
            viewHistoryLink.href = historyBaseUrl + '?entity_id=' + encodeURIComponent(entity_id) + '&cost_head=' + encodeURIComponent(cost_head) + '&expense_type=' + encodeURIComponent(expense_type);
            viewHistoryLink.style.display = '';
        } else {
            viewHistoryLink.style.display = 'none';
        }
    }

    async function fetchDetails() {
        const entity_id = entitySelect.value;
        const cost_head = costHeadSelect.value;
        const expense_type = expenseTypeSelect.value;
        updateViewHistoryLink();

        if (!entity_id || !cost_head || !expense_type) {
            entityBudgetId.value = '';
            budgetAmountEl.textContent = '0';
            totalExpensesEl.textContent = '0';
            availableBalanceEl.textContent = '0';
            tbody.innerHTML = '';
            return null;
        }

        const url = `${detailsUrl}?entity_id=${encodeURIComponent(entity_id)}&cost_head=${encodeURIComponent(cost_head)}&expense_type=${encodeURIComponent(expense_type)}`;
        
        try {
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            
            if (!data || !data.success) {
                // No budget found or error
                entityBudgetId.value = '';
                budgetAmountEl.textContent = '0';
                totalExpensesEl.textContent = '0';
                availableBalanceEl.textContent = '0';
                tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted">' + (data.message || 'No budget found') + '</td></tr>';
                updateBalance();
                var deleteForm = document.getElementById('deleteBudgetForm');
                if (deleteForm) deleteForm.classList.add('d-none');
                console.log('Budget not found:', data.message || 'Unknown error');
                return null;
            }

            entityBudgetId.value = data.entity_budget_id || '';
            budgetAmountEl.textContent = data.budget_amount ?? '0';
            totalExpensesEl.textContent = data.total_expenses ?? '0';
            availableBalanceEl.textContent = data.available_balance ?? '0';
            renderExpenses(data.expenses || [], data);
            updateBalance();
            var deleteForm = document.getElementById('deleteBudgetForm');
            var deleteBtn = document.getElementById('deleteBudgetBtn');
            if (deleteForm && deleteBtn) {
                if (data.entity_budget_id) {
                    deleteForm.action = "{{ url('entity-budget') }}/" + data.entity_budget_id;
                    deleteBtn.classList.remove('d-none');
                } else {
                    deleteBtn.classList.add('d-none');
                }
            }
            return data;
        } catch (error) {
            console.error('Error fetching budget details:', error);
            entityBudgetId.value = '';
            budgetAmountEl.textContent = '0';
            totalExpensesEl.textContent = '0';
            availableBalanceEl.textContent = '0';
            tbody.innerHTML = '<tr><td colspan="8" class="text-center text-danger">Error loading budget details</td></tr>';
            updateBalance();
            var deleteForm = document.getElementById('deleteBudgetForm');
            var deleteBtn = document.getElementById('deleteBudgetBtn');
            if (deleteBtn) deleteBtn.classList.add('d-none');
            return null;
        }
    }

    const editExpenseBase = "{{ url('budget-expenses') }}";
    function renderExpenses(expenses, meta = {}) {
        tbody.innerHTML = '';
        if (!expenses || expenses.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center">No expenses found</td></tr>';
            return;
        }
        expenses.forEach(exp => {
            const editUrl = exp.id ? (editExpenseBase + '/' + exp.id + '/edit') : '#';
            const printUrl = exp.print_url ? exp.print_url : (exp.id ? (editExpenseBase + '/' + exp.id + '/print') : '#');
            tbody.innerHTML += `
                <tr>
                    <td>${exp.expense_date}</td>
                    <td>${meta.entity_name ?? exp.entity_name ?? ''}</td>
                    <td>${meta.cost_head ?? exp.cost_head ?? ''}</td>
                    <td>${meta.expense_type ?? exp.expense_type ?? ''}</td>
                    <td>${exp.expense_amount}</td>
                    <td>${exp.description ?? '-'}</td>
                    <td>${exp.balance_after}</td>
                    <td>${exp.id ? `<a href="${editUrl}" class="btn btn-sm btn-outline-primary me-1">Edit</a><a href="${printUrl}" target="_blank" class="btn btn-sm btn-outline-secondary me-1">Print</a><button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteExpense(${exp.id})">Delete</button>` : ''}</td>
                </tr>
            `;
        });
    }

    if (savedExpenseFromSession && savedExpenseFromSession.id) {
        savedExpenseFromSession.print_url = savedPrintUrlFromSession || savedExpenseFromSession.print_url || null;
        renderExpenses([savedExpenseFromSession], {
            entity_name: savedExpenseFromSession.entity_name,
            cost_head: savedExpenseFromSession.cost_head,
            expense_type: savedExpenseFromSession.expense_type,
        });
    }

    function syncVatOptions() {
        if (!applyVatCheck.checked) {
            ksaCompanyWrap.style.display = 'none';
            isContractingCheck.checked = false;
            return;
        }
        ksaCompanyWrap.style.display = '';
    }
    function getVatPercent() {
        if (!applyVatCheck.checked) return 0;
        return isContractingCheck.checked ? 15 : 5;
    }

    function getLineRows() {
        return Array.from(expenseLinesBody.querySelectorAll('.expense-line-row'));
    }

    function refreshLineIndexes() {
        const rows = getLineRows();
        rows.forEach((row, index) => {
            row.querySelector('.expense-amount').name = `line_items[${index}][expense_amount]`;
            row.querySelector('.expense-quantity').name = `line_items[${index}][quantity]`;
            row.querySelector('.expense-date').name = `line_items[${index}][expense_date]`;
            row.querySelector('.expense-description').name = `line_items[${index}][description]`;
            const removeBtn = row.querySelector('.remove-line-btn');
            if (removeBtn) {
                removeBtn.disabled = rows.length === 1;
            }
        });
    }

    function addLineItem(defaults = {}) {
        const row = document.createElement('tr');
        row.className = 'expense-line-row';
        row.innerHTML = `
            <td>
                <input type="number" step="0.01" min="0" class="form-control expense-amount" required placeholder="Amount excluding VAT" value="${defaults.expense_amount ?? ''}">
            </td>
            <td>
                <input type="number" min="1" step="1" class="form-control expense-quantity" required value="${defaults.quantity ?? 1}">
            </td>
            <td>
                <input type="date" class="form-control expense-date" required value="${defaults.expense_date ?? '{{ date('Y-m-d') }}'}">
            </td>
            <td>
                <textarea class="form-control expense-description" rows="1" placeholder="Description">${defaults.description ?? ''}</textarea>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger remove-line-btn">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;
        expenseLinesBody.appendChild(row);
        refreshLineIndexes();
        updateBalance();
    }

    function getTotals() {
        const vatPct = getVatPercent();
        let beforeVatTotal = 0;
        let vatTotal = 0;

        getLineRows().forEach((row) => {
            const amount = parseFloat(row.querySelector('.expense-amount').value) || 0;
            const quantity = Math.max(parseInt(row.querySelector('.expense-quantity').value || '1', 10) || 1, 1);
            const lineAmount = amount * quantity;
            beforeVatTotal += lineAmount;
            vatTotal += (lineAmount * vatPct / 100);
        });

        beforeVatTotal = Math.round(beforeVatTotal * 100) / 100;
        vatTotal = Math.round(vatTotal * 100) / 100;
        return {
            vatPct,
            beforeVatTotal,
            vatTotal,
            totalWithVat: Math.round((beforeVatTotal + vatTotal) * 100) / 100,
        };
    }

    function updateVatPreview() {
        const totals = getTotals();
        vatPercentLabel.textContent = totals.vatPct;
        vatAmountPreview.textContent = totals.vatTotal.toFixed(2);
        totalWithVatPreview.textContent = totals.totalWithVat.toFixed(2);
    }

    function updateBalance() {
        const totals = getTotals();
        const totalNewExpense = totals.totalWithVat;
        const budgetAmount = parseFloat(String(budgetAmountEl.textContent).replace(/[,]/g, '')) || 0;
        const totalExpenses = parseFloat(String(totalExpensesEl.textContent).replace(/[,]/g, '')) || 0;
        newExpenseEl.textContent = totalNewExpense.toFixed(2);
        availableBalanceEl.textContent = (budgetAmount - totalExpenses - totalNewExpense).toFixed(2);
        updateVatPreview();
    }

    function populateCostHeads() {
        const type = expenseTypeSelect.value;
        const currentVal = costHeadSelect.value;
        costHeadSelect.innerHTML = '<option value="">Select Cost Head</option>';
        if (type && costHeadsByExpenseType[type]) {
            costHeadsByExpenseType[type].forEach(function(name) {
                const opt = document.createElement('option');
                opt.value = name;
                opt.textContent = name;
                if (name === currentVal) opt.selected = true;
                costHeadSelect.appendChild(opt);
            });
        }
    }
    expenseTypeSelect.addEventListener('change', function() {
        populateCostHeads();
        costHeadSelect.value = '';
        updateViewHistoryLink();
        fetchDetails();
    });
    entitySelect.addEventListener('change', fetchDetails);
    costHeadSelect.addEventListener('change', fetchDetails);
    addLineBtn.addEventListener('click', function () {
        addLineItem();
    });
    expenseLinesBody.addEventListener('click', function (event) {
        const removeBtn = event.target.closest('.remove-line-btn');
        if (!removeBtn) return;
        const row = removeBtn.closest('.expense-line-row');
        if (row && getLineRows().length > 1) {
            row.remove();
            refreshLineIndexes();
            updateBalance();
        }
    });
    expenseLinesBody.addEventListener('input', function (event) {
        if (event.target.closest('.expense-line-row')) {
            updateBalance();
        }
    });
    updateViewHistoryLink();
    applyVatCheck.addEventListener('change', function () {
        syncVatOptions();
        updateBalance();
    });
    isContractingCheck.addEventListener('change', updateBalance);
    refreshLineIndexes();
    syncVatOptions();
    updateVatPreview();

    // Let the form submit normally.

    // Delete expense function
    window.deleteExpense = async function(expenseId) {
        if (!confirm('Are you sure you want to delete this expense?')) {
            return;
        }
        try {
            const response = await fetch(`/budget-expenses/${expenseId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                },
            });
            if (response.ok) {
                renderFlash('Expense deleted successfully.', 'success');
                fetchDetails(); // Refresh the table
            } else {
                renderFlash('Failed to delete expense.', 'danger');
            }
        } catch (err) {
            console.error(err);
            renderFlash('Error deleting expense.', 'danger');
        }
    };
});
</script>
@endsection
