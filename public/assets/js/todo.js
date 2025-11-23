// Todo management JavaScript

let allTodos = [];

// Initialize todo list page
async function initTodoList() {
	await loadTodos();
	setupFilters();
}

// Load todos from API
async function loadTodos() {
	showLoading("loadingIndicator");
	hideError("errorMessage");

	try {
		const todos = await apiRequest("/todos");
		allTodos = Array.isArray(todos) ? todos : todos?.["hydra:member"] || [];
		renderTodos(allTodos);
	} catch (error) {
		showError("errorMessage", error.message || "Failed to load todos");
	} finally {
		hideLoading("loadingIndicator");
	}
}

// Render todos to the page
function renderTodos(todos) {
	const container = document.getElementById("todosContainer");
	const emptyState = document.getElementById("emptyState");

	if (!container) return;

	if (todos.length === 0) {
		container.innerHTML = "";
		emptyState.style.display = "block";
		return;
	}

	emptyState.style.display = "none";

	container.innerHTML = todos.map((todo) => createTodoCard(todo)).join("");
}

// Create todo card HTML
function createTodoCard(todo) {
	const isCompleted = todo.completedAt != null; // Checks for both null and undefined
	const dueDateShort = todo.dueDate ? formatDateShort(todo.dueDate) : null;
	const isOverdue =
		todo.dueDate && new Date(todo.dueDate) < new Date() && !isCompleted;
	const priorityBadge = todo.priority
		? `<span class="badge badge-priority priority-${todo.priority.toLowerCase()}">${todo.priority}</span>`
		: "";

	return `
        <div class="todo-card ${isCompleted ? "completed" : ""}" data-id="${todo.id}">
            <div class="todo-checkbox ${isCompleted ? "completed" : ""}" onclick="toggleTodo(${todo.id})"></div>
            <div class="todo-content">
                <span class="todo-title">${escapeHtml(todo.title)}</span>
                ${priorityBadge}
                ${todo.description ? `<span class="todo-description">${escapeHtml(todo.description)}</span>` : ""}
            </div>
            ${dueDateShort ? `<span class="todo-due-date ${isOverdue ? "overdue" : ""}">${dueDateShort}</span>` : ""}
            <div class="todo-actions">
                <a href="/todos/${todo.id}/edit" class="btn-icon btn-icon-edit" title="Edit" onclick="event.stopPropagation()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                </a>
                <button class="btn-icon btn-icon-delete" onclick="event.stopPropagation(); event.preventDefault(); deleteTodo(${todo.id})" title="Delete">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                    </svg>
                </button>
            </div>
        </div>
    `;
}

// Setup filters
function setupFilters() {
	const searchInput = document.getElementById("searchInput");
	const priorityFilter = document.getElementById("priorityFilter");
	const statusFilter = document.getElementById("statusFilter");
	const sortSelect = document.getElementById("sortSelect");

	// Filter handlers
	const applyFilters = () => {
		let filtered = [...allTodos];

		// Search filter
		if (searchInput?.value) {
			const searchTerm = searchInput.value.toLowerCase();
			filtered = filtered.filter(
				(todo) =>
					todo.title.toLowerCase().includes(searchTerm) ||
					todo.description?.toLowerCase().includes(searchTerm),
			);
		}

		// Priority filter
		if (priorityFilter?.value) {
			filtered = filtered.filter(
				(todo) => todo.priority === priorityFilter.value,
			);
		}

		// Status filter
		if (statusFilter?.value) {
			if (statusFilter.value === "active") {
				filtered = filtered.filter((todo) => !todo.completedAt);
			} else if (statusFilter.value === "completed") {
				filtered = filtered.filter((todo) => todo.completedAt);
			}
		}

		// Sort
		if (sortSelect?.value) {
			const [field, direction] = sortSelect.value.split("-");
			filtered.sort((a, b) => {
				let aVal = a[field];
				let bVal = b[field];

				if (field === "priority") {
					const priorityOrder = { HIGH: 3, MEDIUM: 2, LOW: 1, null: 0 };
					aVal = priorityOrder[aVal] || 0;
					bVal = priorityOrder[bVal] || 0;
				} else if (
					field.includes("Date") ||
					field === "createdAt" ||
					field === "updatedAt"
				) {
					aVal = aVal ? new Date(aVal).getTime() : 0;
					bVal = bVal ? new Date(bVal).getTime() : 0;
				} else {
					aVal = (aVal || "").toString().toLowerCase();
					bVal = (bVal || "").toString().toLowerCase();
				}

				if (direction === "asc") {
					return aVal > bVal ? 1 : aVal < bVal ? -1 : 0;
				} else {
					return aVal < bVal ? 1 : aVal > bVal ? -1 : 0;
				}
			});
		}

		renderTodos(filtered);
	};

	if (searchInput) searchInput.addEventListener("input", applyFilters);
	if (priorityFilter) priorityFilter.addEventListener("change", applyFilters);
	if (statusFilter) statusFilter.addEventListener("change", applyFilters);
	if (sortSelect) sortSelect.addEventListener("change", applyFilters);
}

// Initialize todo create page
async function initTodoCreate() {
	const form = document.getElementById("createTodoForm");
	if (form) {
		form.addEventListener("submit", async (e) => {
			e.preventDefault();
			hideError("errorMessage");

			const formData = {
				title: document.getElementById("title").value,
				description: document.getElementById("description").value || null,
				priority: document.getElementById("priority").value || null,
				dueDate: document.getElementById("dueDate").value || null,
			};

			try {
				await createTodo(formData);
				window.location.href = "/todos";
			} catch (error) {
				showError("errorMessage", error.message || "Failed to create todo");
			}
		});
	}
}

// Initialize todo edit page
async function initTodoEdit(todoId) {
	showLoading("loadingIndicator");

	try {
		const todo = await apiRequest(`/todos/${todoId}`);
		populateEditForm(todo);
		hideLoading("loadingIndicator");
		document.getElementById("editTodoForm").style.display = "block";
	} catch (error) {
		hideLoading("loadingIndicator");
		showError("errorMessage", error.message || "Failed to load todo");
	}

	const form = document.getElementById("editTodoForm");
	if (form) {
		form.addEventListener("submit", async (e) => {
			e.preventDefault();
			hideError("errorMessage");

			const formData = {
				title: document.getElementById("title").value,
				description: document.getElementById("description").value || null,
				priority: document.getElementById("priority").value || null,
				dueDate: document.getElementById("dueDate").value || null,
			};

			try {
				await updateTodo(todoId, formData);
				window.location.href = "/todos";
			} catch (error) {
				showError("errorMessage", error.message || "Failed to update todo");
			}
		});
	}

	const deleteBtn = document.getElementById("deleteBtn");
	if (deleteBtn) {
		deleteBtn.addEventListener("click", async () => {
			if (confirm("Are you sure you want to delete this todo?")) {
				try {
					await deleteTodo(todoId);
					window.location.href = "/todos";
				} catch (error) {
					showError("errorMessage", error.message || "Failed to delete todo");
				}
			}
		});
	}
}

// Populate edit form with todo data
function populateEditForm(todo) {
	document.getElementById("title").value = todo.title || "";
	document.getElementById("description").value = todo.description || "";
	document.getElementById("priority").value = todo.priority || "";
	document.getElementById("dueDate").value = formatDateForInput(todo.dueDate);
}

// Create todo
async function createTodo(data) {
	return await apiRequest("/todos", {
		method: "POST",
		body: JSON.stringify(data),
	});
}

// Update todo
async function updateTodo(id, data) {
	return await apiRequest(`/todos/${id}`, {
		method: "PUT",
		body: JSON.stringify(data),
	});
}

// Delete todo
async function deleteTodo(id) {
	if (!confirm("Are you sure you want to delete this todo?")) {
		return;
	}
	try {
		await apiRequest(`/todos/${id}`, {
			method: "DELETE",
		});
		await loadTodos();
	} catch (error) {
		alert(error.message || "Failed to delete todo");
	}
}

// Toggle todo completion status
async function toggleTodo(id) {
	try {
		// Fetch current todo state to ensure we have the latest data
		const currentTodo = await apiRequest(`/todos/${id}`);
		const isCompleted = currentTodo.completedAt != null; // Handle both null and undefined

		await apiRequest(`/todos/${id}`, {
			method: "PATCH",
			headers: {
				"Content-Type": "application/merge-patch+json",
			},
			body: JSON.stringify({
				completedAt: isCompleted ? null : new Date().toISOString(),
			}),
		});
		await loadTodos();
	} catch (error) {
		alert(error.message || "Failed to toggle todo completion");
	}
}

// Escape HTML to prevent XSS
function escapeHtml(text) {
	const div = document.createElement("div");
	div.textContent = text;
	return div.innerHTML;
}
