(function () {
    'use strict';

    const { request, escapeHtml, formatCurrency, setButtonLoading, debounce } = window.CLApi;
    const { clearErrors, applyErrors, bindLiveClear } = window.CLValidation;

    let categoriesCache = [];
    let pendingDeleteId = null;

    const tbody = document.getElementById('categoriesTableBody');
    const searchInput = document.getElementById('categorySearchInput');
    const resultMeta = document.getElementById('categoryResultMeta');

    const modalEl = document.getElementById('categoryModal');
    const categoryModal = new window.bootstrap.Modal(modalEl);
    const form = document.getElementById('categoryForm');
    const modalTitle = document.getElementById('categoryModalTitle');
    const submitBtn = document.getElementById('categorySubmitBtn');

    const deleteModalEl = document.getElementById('deleteCategoryModal');
    const deleteModal = new window.bootstrap.Modal(deleteModalEl);
    const deleteNameEl = document.getElementById('deleteCategoryName');
    const deleteWarningEl = document.getElementById('deleteCategoryWarning');
    const confirmDeleteBtn = document.getElementById('confirmDeleteCategoryBtn');

    bindLiveClear(form);

    async function loadCategories() {
        const q = searchInput.value.trim();
        const url = q ? `api/categories.php?search=${encodeURIComponent(q)}` : 'api/categories.php';
        try {
            const res = await request(url);
            categoriesCache = res.categories || [];
            renderCategories(categoriesCache);
            updateKpis(categoriesCache);
        } catch (err) {
            tbody.innerHTML = `<tr><td colspan="6" class="cl-empty-state text-danger small">${escapeHtml(err.message)}</td></tr>`;
            window.CLToast.show(err.message || 'Failed to load categories.', 'danger');
        }
    }

    function updateKpis(rows) {
        const totalSkus = rows.reduce((acc, r) => acc + Number(r.active_products || 0), 0);
        const totalVal = rows.reduce((acc, r) => acc + Number(r.inventory_value || 0), 0);
        document.getElementById('catKpiTotal').textContent = String(rows.length);
        document.getElementById('catKpiSkus').textContent = String(totalSkus);
        document.getElementById('catKpiValue').textContent = formatCurrency(totalVal);
    }

    function renderCategories(rows) {
        resultMeta.textContent = `${rows.length} ${rows.length === 1 ? 'category' : 'categories'} shown`;

        if (rows.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="cl-empty-state">
                        <div class="fw-semibold text-dark mb-1">No categories found</div>
                        <p class="small mb-0">Try adjusting your search or create a new category.</p>
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = rows.map((cat) => `
            <tr>
                <td><span class="cl-code-tag">${escapeHtml(cat.code)}</span></td>
                <td>
                    <a href="products.php?category_id=${Number(cat.id)}" class="cl-cell-title text-decoration-none">${escapeHtml(cat.name)}</a>
                    ${cat.description ? `<div class="cl-cell-sub">${escapeHtml(cat.description)}</div>` : ''}
                </td>
                <td class="text-end cl-num fw-medium">${Number(cat.active_products)}</td>
                <td class="text-end cl-num">${Number(cat.total_units).toLocaleString()}</td>
                <td class="text-end cl-num fw-medium">${formatCurrency(cat.inventory_value)}</td>
                <td class="text-end text-nowrap">
                    <div class="d-inline-flex gap-1">
                        <button type="button" class="btn btn-sm cl-btn-subtle" data-edit-cat="${Number(cat.id)}">Edit</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-delete-cat="${Number(cat.id)}">Delete</button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    function openCreateModal() {
        clearErrors(form);
        form.reset();
        form.id.value = '';
        modalTitle.textContent = 'New Category';
        submitBtn.textContent = 'Create Category';
        categoryModal.show();
    }

    function openEditModal(id) {
        const cat = categoriesCache.find((c) => Number(c.id) === Number(id));
        if (!cat) return;
        clearErrors(form);
        form.id.value = String(cat.id);
        form.name.value = cat.name || '';
        form.code.value = cat.code || '';
        form.description.value = cat.description || '';
        modalTitle.textContent = 'Edit Category';
        submitBtn.textContent = 'Save Changes';
        categoryModal.show();
    }

    function openDeleteModal(id) {
        const cat = categoriesCache.find((c) => Number(c.id) === Number(id));
        if (!cat) return;
        pendingDeleteId = Number(cat.id);
        deleteNameEl.textContent = `${cat.name} (${cat.code})`;
        const linked = Number(cat.total_products || 0);
        if (linked > 0) {
            deleteWarningEl.textContent = `Heads up: ${linked} product(s) currently reference this category, so deletion will be blocked until those products are reassigned.`;
            deleteWarningEl.classList.add('text-danger');
        } else {
            deleteWarningEl.textContent = 'This category has no assigned products and can be safely removed.';
            deleteWarningEl.classList.remove('text-danger');
        }
        deleteModal.show();
    }

    function validateClient(payload) {
        const errors = {};
        if (!payload.name || payload.name.length < 2) {
            errors.name = 'Category name must be at least 2 characters.';
        }
        if (!payload.code || !/^[A-Z0-9-]{2,12}$/.test(payload.code)) {
            errors.code = 'Use 2–12 uppercase letters, digits, or hyphens.';
        }
        if (payload.description.length > 255) {
            errors.description = 'Description cannot exceed 255 characters.';
        }
        return errors;
    }

    document.getElementById('addCategoryBtn').addEventListener('click', openCreateModal);

    searchInput.addEventListener('input', debounce(loadCategories, 220));

    tbody.addEventListener('click', (ev) => {
        const editBtn = ev.target.closest('[data-edit-cat]');
        if (editBtn) {
            openEditModal(editBtn.getAttribute('data-edit-cat'));
            return;
        }
        const delBtn = ev.target.closest('[data-delete-cat]');
        if (delBtn) {
            openDeleteModal(delBtn.getAttribute('data-delete-cat'));
        }
    });

    form.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        clearErrors(form);

        const id = form.id.value.trim();
        const payload = {
            name: form.name.value.trim(),
            code: form.code.value.trim().toUpperCase(),
            description: form.description.value.trim()
        };

        const clientErrors = validateClient(payload);
        if (Object.keys(clientErrors).length > 0) {
            applyErrors(form, clientErrors);
            return;
        }

        if (id) {
            payload.id = Number(id);
        }

        setButtonLoading(submitBtn, true, id ? 'Saving...' : 'Creating...');
        try {
            const res = await request('api/categories.php', {
                method: id ? 'PUT' : 'POST',
                body: payload
            });
            categoryModal.hide();
            window.CLToast.show(res.message || 'Category saved.', 'success');
            await loadCategories();
        } catch (err) {
            if (err.errors) {
                applyErrors(form, err.errors);
            }
            window.CLToast.show(err.message || 'Could not save category.', 'danger');
        } finally {
            setButtonLoading(submitBtn, false);
        }
    });

    confirmDeleteBtn.addEventListener('click', async () => {
        if (!pendingDeleteId) return;
        setButtonLoading(confirmDeleteBtn, true, 'Deleting...');
        try {
            const res = await request(`api/categories.php?id=${pendingDeleteId}`, {
                method: 'DELETE',
                body: { id: pendingDeleteId }
            });
            deleteModal.hide();
            window.CLToast.show(res.message || 'Category deleted.', 'success');
            await loadCategories();
        } catch (err) {
            deleteModal.hide();
            window.CLToast.show(err.message || 'Unable to delete category.', 'warning');
        } finally {
            pendingDeleteId = null;
            setButtonLoading(confirmDeleteBtn, false);
        }
    });

    loadCategories();
})();
