// Authentication JavaScript

function initLogin() {
	const form = document.getElementById("loginForm");
	if (!form) return;

	form.addEventListener("submit", async (e) => {
		e.preventDefault();
		hideError("errorMessage");

		const email = document.getElementById("email").value;
		const password = document.getElementById("password").value;

		try {
			const response = await fetch("/api/auth", {
				method: "POST",
				headers: {
					"Content-Type": "application/json",
				},
				body: JSON.stringify({ email, password }),
			});

			if (!response.ok) {
				const errorData = await response.json().catch(() => ({}));
				throw new Error(
					errorData.message || errorData["hydra:description"] || "Login failed",
				);
			}

			const data = await response.json();

			if (data.token) {
				setToken(data.token);
				window.location.href = "/todos";
			} else {
				throw new Error("No token received");
			}
		} catch (error) {
			showError(
				"errorMessage",
				error.message || "Login failed. Please check your credentials.",
			);
		}
	});
}

function initRegister() {
	const form = document.getElementById("registerForm");
	if (!form) return;

	form.addEventListener("submit", async (e) => {
		e.preventDefault();
		hideError("errorMessage");

		const email = document.getElementById("email").value;
		const plainPassword = document.getElementById("plainPassword").value;
		const firstname = document.getElementById("firstname").value;
		const lastname = document.getElementById("lastname").value;

		try {
			// Register user
			const registerResponse = await fetch("/api/users", {
				method: "POST",
				headers: {
					"Content-Type": "application/json",
				},
				body: JSON.stringify({
					email,
					plainPassword,
					firstname,
					lastname,
				}),
			});

			if (!registerResponse.ok) {
				const errorData = await registerResponse.json().catch(() => ({}));
				const errorMessage =
					errorData["hydra:description"] ||
					errorData.message ||
					"Registration failed";
				throw new Error(errorMessage);
			}

			// Auto-login after registration
			const loginResponse = await fetch("/api/auth", {
				method: "POST",
				headers: {
					"Content-Type": "application/json",
				},
				body: JSON.stringify({ email, password: plainPassword }),
			});

			if (!loginResponse.ok) {
				throw new Error(
					"Registration successful, but login failed. Please login manually.",
				);
			}

			const loginData = await loginResponse.json();

			if (loginData.token) {
				setToken(loginData.token);
				window.location.href = "/todos";
			} else {
				throw new Error(
					"Registration successful, but no token received. Please login manually.",
				);
			}
		} catch (error) {
			showError(
				"errorMessage",
				error.message || "Registration failed. Please try again.",
			);
		}
	});
}

// Handle logout
document.addEventListener("DOMContentLoaded", function () {
	const logoutLinks = document.querySelectorAll('a[href*="logout"]');
	logoutLinks.forEach((link) => {
		link.addEventListener("click", function (e) {
			e.preventDefault();
			removeToken();
			window.location.href = "/login";
		});
	});
});
