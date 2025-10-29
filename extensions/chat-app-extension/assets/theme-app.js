// theme-app.js
const API_URL = "/apps/chat-app-review";

document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("chatForm");
    const resp = document.getElementById("response");
    if (!form) return;

    form.addEventListener("submit", async (e) => {
        e.preventDefault();
        resp.textContent = "Submitting...";

        const payload = {
            name: document.getElementById("name").value.trim(),
            email: document.getElementById("email").value.trim(),
            contact: document.getElementById("contact").value.trim(),
            message: document.getElementById("message").value.trim(),
        };

        try {
            const res = await fetch(API_URL, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                },
                body: JSON.stringify(payload),
                // No credentials needed; proxy runs on storefront origin
            });

            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                resp.textContent = data?.message || "Submission failed";
                return;
            }
            resp.textContent = data?.message || "user review data saved";
            form.reset();
        } catch (e2) {
            resp.textContent = "Network error, please try again.";
        }
    });
});
