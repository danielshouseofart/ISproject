"use strict";

// Keep the signed-in display profile in browser storage; PHP sessions still authorize requests.
const SESSION_KEY = "agroAdvisoryCurrentUser";

// Read the browser's cached profile without breaking the page if its JSON is invalid.
function currentUser() {
  try {
    return JSON.parse(localStorage.getItem(SESSION_KEY) || "null");
  } catch (_) {
    return null;
  }
}

// Escape untrusted text before inserting it into HTML templates.
function esc(value) {
  return String(value ?? "").replace(
    /[&<>"']/g,
    (character) =>
      ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#39;",
      })[character],
  );
}

// Display a form/API status message and optionally mark it as successful.
function showMessage(element, message, success = false) {
  if (!element) return;
  element.textContent = message;
  element.classList.toggle("success", success);
}

// Send same-origin requests to the PHP API and turn HTTP/API failures into readable errors.
async function api(action, options = {}) {
  const [name, query = ""] = action.split("?", 2);
  const url = `assets/api.php?action=${encodeURIComponent(name)}${query ? `&${query}` : ""}`;
  const headers = { ...(options.headers || {}) };
  if (options.body instanceof FormData) {
    delete headers["Content-Type"];
  } else if (!headers["Content-Type"]) {
    headers["Content-Type"] = "application/json";
  }
  const response = await fetch(url, {
    credentials: "same-origin",
    ...options,
    headers,
  });
  let result;
  try {
    result = await response.json();
  } catch (_) {
    throw new Error(`The server returned an unexpected response (HTTP ${response.status}).`);
  }
  if (!response.ok) throw new Error(result.error || "The request failed.");
  return result;
}

// Clear the browser profile and let the server destroy its session.
function signOut() {
  localStorage.removeItem(SESSION_KEY);
  window.location.assign("logout.php");
}

// Connect shared sign-out and responsive menu buttons on pages that contain them.
document.querySelectorAll("[data-signout]").forEach((button) => {
  button.addEventListener("click", signOut);
});
document.querySelectorAll("[data-menu]").forEach((button) => {
  button.addEventListener("click", () =>
    document.querySelector(".sidebar")?.classList.toggle("open"),
  );
});

const user = currentUser();
if (user) {
  // Fill the shared header identity and load the saved profile photo or initials fallback.
  document.querySelectorAll("[data-user-name]").forEach((element) => {
    element.textContent = user.name || "User";
  });
  document.querySelectorAll("[data-user-role]").forEach((element) => {
    element.textContent = user.role === "admin" ? "Administrator" : "Farmer";
  });
  const avatarElements = [...document.querySelectorAll("[data-user-avatar]")];
  const initials = String(user.name || "U")
    .split(/\s+/)
    .map((part) => part[0])
    .join("")
    .slice(0, 2)
    .toUpperCase();
  const storageKey = `agroAdvisoryAvatar:${user.id}`;
  const localAvatar = localStorage.getItem(storageKey);
  const showAvatar = (element, image) => {
    element.textContent = "";
    if (image) {
      const picture = document.createElement("img");
      picture.src = image;
      picture.alt = "";
      element.append(picture);
    } else {
      element.textContent = initials;
    }
  };
  const showProfilePhoto = (element, source) => {
    const picture = document.createElement("img");
    picture.alt = "";
    picture.addEventListener("error", () => showAvatar(element, localAvatar), { once: true });
    picture.src = source;
    element.replaceChildren(picture);
  };
  avatarElements.forEach((element) => {
    if (user.role === "farmer" || user.role === "admin") {
      const link = document.createElement("a");
      link.className = "profile-avatar-link";
      link.href = user.role === "admin" ? "admin-profile.php" : "farm-profile.php";
      link.setAttribute("aria-label", "Open your profile");
      element.replaceWith(link);
      link.append(element);
    }
    showProfilePhoto(element, `assets/api.php?action=profile-photo&v=${Date.now()}`);
  });

  const profilePhotoForm = document.getElementById("profile-photo-form");
  if (profilePhotoForm) {
    // Upload a profile photo and refresh the visible avatar after the API confirms success.
    profilePhotoForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      const button = profilePhotoForm.querySelector('[type="submit"]');
      const message = document.getElementById("profile-photo-message");
      button.disabled = true;
      showMessage(message, "Saving your photo...");
      try {
        await api("update-profile-photo", {
          method: "POST",
          body: new FormData(profilePhotoForm),
        });
        const photoUrl = `assets/api.php?action=profile-photo&v=${Date.now()}`;
        avatarElements.forEach((element) => showProfilePhoto(element, photoUrl));
        profilePhotoForm.reset();
        showMessage(message, "Your profile photo has been saved.", true);
      } catch (error) {
        showMessage(message, error.message);
      } finally {
        button.disabled = false;
      }
    });
  }
}

const requestForm = document.getElementById("request-form");
if (requestForm) {
  // Submit structured crop context and navigate to the stored advice result.
  requestForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    const button = requestForm.querySelector('[type="submit"]');
    const message = document.getElementById("form-message");
    const data = Object.fromEntries(new FormData(requestForm));
    button.disabled = true;
    showMessage(message, "Preparing your advice...");
    try {
      const result = await api("advisory", {
        method: "POST",
        body: JSON.stringify(data),
      });
      window.location.assign(`advisory-results.php?id=${result.id}`);
    } catch (error) {
      showMessage(message, error.message);
      button.disabled = false;
    }
  });
}

const profileForm = document.getElementById("profile-form");
if (profileForm) {
  // Save profile edits and refresh the cached profile used by the page header.
  profileForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    const button = profileForm.querySelector('[type="submit"]');
    const message = document.getElementById("profile-message");
    const data = Object.fromEntries(new FormData(profileForm));
    button.disabled = true;
    showMessage(message, "Saving your profile...");
    try {
    const result = await api(profileForm.dataset.profileAction || "update-profile", {
        method: "POST",
        body: JSON.stringify(data),
      });
      localStorage.setItem(SESSION_KEY, JSON.stringify(result.user));
      showMessage(message, "Your profile has been updated.", true);
      window.setTimeout(() => window.location.reload(), 700);
    } catch (error) {
      showMessage(message, error.message);
      button.disabled = false;
    }
  });
}

const chatForm = document.getElementById("chat-form");
if (chatForm) {
  // Append the farmer's question, request rule-based guidance and render its sources.
  const transcript = document.getElementById("chat-messages");
  chatForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    const button = chatForm.querySelector('[type="submit"]');
    const status = document.getElementById("chat-status");
    const input = chatForm.elements.namedItem("message");
    const question = input.value.trim();
    if (!question) return;
    const userMessage = document.createElement("div");
    userMessage.className = "chat-message farmer-message";
    const userText = document.createElement("p");
    userText.textContent = question;
    userMessage.append(userText);
    transcript.append(userMessage);
    input.value = "";
    button.disabled = true;
    showMessage(status, "Checking the crop guidance...");
    try {
      const result = await api("chatbot", {
        method: "POST",
        body: JSON.stringify({ message: question }),
      });
      const botMessage = document.createElement("div");
      botMessage.className = "chat-message bot-message";
      const answer = document.createElement("p");
      answer.textContent = result.reply;
      answer.style.whiteSpace = "pre-line";
      botMessage.append(answer);
      if (result.sources?.length) {
        const sourceList = document.createElement("p");
        sourceList.className = "chat-sources";
        result.sources.forEach((source, index) => {
          if (index) sourceList.append(document.createTextNode(" · "));
          const link = document.createElement("a");
          link.href = source.url;
          link.target = "_blank";
          link.rel = "noopener noreferrer";
          link.textContent = source.title;
          sourceList.append(link);
        });
        botMessage.append(sourceList);
      }
      transcript.append(botMessage);
      showMessage(status, "");
      transcript.scrollTop = transcript.scrollHeight;
    } catch (error) {
      showMessage(status, error.message);
    } finally {
      button.disabled = false;
      input.focus();
    }
  });
}

const resultPanel = document.getElementById("advisory-result");
if (resultPanel) {
  // Load a single owned advisory, or the latest advisory when no ID is provided.
  (async () => {
    const id = new URLSearchParams(location.search).get("id");
    const action = id ? `advisory?id=${encodeURIComponent(id)}` : "my-advisories";
    try {
      const result = await api(action);
      const record = result.advisory || result.advisories?.[0];
      if (!record) {
        document.getElementById("advisory-message").textContent =
          "You have not requested advice yet.";
        return;
      }
      document.getElementById("advisory-title").textContent =
        `${record.crop} - ${record.stage}`;
      document.getElementById("advisory-message").textContent = record.advice;
      document.getElementById("advisory-status").textContent = "Advice ready";
      ["crop", "country", "county", "stage", "weather"].forEach((key) => {
        const element = document.getElementById(`meta-${key}`);
        if (element) element.textContent = record[key] || "Not specified";
      });
      const sourceBox = document.getElementById("meta-sources");
      if (sourceBox) {
        const sources = JSON.parse(record.sources || "[]");
        sourceBox.innerHTML = sources
          .map(
            (source) =>
              `<a href="${esc(source.url)}" target="_blank" rel="noopener noreferrer">${esc(source.title)}</a>`,
          )
          .join("<br>");
      }
    } catch (error) {
      document.getElementById("advisory-message").textContent = error.message;
    }
  })();
}

const historyTable = document.getElementById("history-table");
if (historyTable) {
  // Render only the signed-in farmer's advisory history.
  api("my-advisories")
    .then(({ advisories }) => {
      historyTable.innerHTML = advisories.length
        ? advisories
            .map(
              (item) => `
                <tr>
                  <td>${esc(item.id)}</td><td>${esc(item.crop)}</td><td>${esc(item.stage)}</td>
                  <td><span class="badge approved">Advice ready</span></td><td>${esc(item.created_at)}</td>
                  <td><a href="advisory-results.php?id=${encodeURIComponent(item.id)}" class="button small secondary">View</a></td>
                </tr>`,
            )
            .join("")
        : '<tr><td colspan="6">No advisory requests yet.</td></tr>';
    })
    .catch((error) => {
      historyTable.innerHTML = `<tr><td colspan="6">${esc(error.message)}</td></tr>`;
    });
}

document.querySelectorAll("[data-farmer-report-form]").forEach((form) => {
  // Submit crop progress/feedback and refresh the matching history table.
  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    const button = form.querySelector('[type="submit"]');
    const message = form.querySelector(".message");
    const data = Object.fromEntries(new FormData(form));
    button.disabled = true;
    try {
      await api("farmer-report", {
        method: "POST",
        body: JSON.stringify(data),
      });
      form.reset();
      showMessage(message, "Your report was submitted.", true);
      loadFarmerReports();
    } catch (error) {
      showMessage(message, error.message);
    } finally {
      button.disabled = false;
    }
  });
});

function loadFarmerReports() {
  // Fetch the report type configured by this page and build its table rows.
  const table = document.getElementById("farmer-reports-table");
  if (!table) return;
  const reportType = table.dataset.reportType || "";
  api(`my-reports?type=${encodeURIComponent(reportType)}`)
    .then(({ reports }) => {
      table.innerHTML = reports.length
        ? reports
            .map(
              (report) => reportType === "feedback"
                ? `<tr><td>${esc(report.rating || "-")}</td><td>${esc(report.content)}</td><td>${esc(report.created_at)}</td></tr>`
                : `<tr><td>${esc(report.crop || "-")}</td><td>${esc(report.stage || "-")}</td>
                <td>${esc(report.content)}</td><td>${esc(report.created_at)}</td></tr>`,
            )
            .join("")
        : `<tr><td colspan="${reportType === "feedback" ? 3 : 4}">You have not submitted any ${reportType === "feedback" ? "feedback" : "progress reports"}.</td></tr>`;
    })
    .catch((error) => {
      table.innerHTML = `<tr><td colspan="5">${esc(error.message)}</td></tr>`;
    });
}
loadFarmerReports();

const adminUsers = document.getElementById("admin-users");
if (adminUsers) {
  // Load account rows and attach the administrator's guarded delete action.
  const usersMessage = document.getElementById("users-message");
  const renderUsers = (users) => {
    adminUsers.innerHTML = users.length
      ? users
          .map(
            (item) => `
              <tr><td>${esc(item.name)}</td><td>${esc(item.email)}</td><td>${esc(item.role === "farmer" ? "Farmer" : "Administrator")}</td>
              <td>${esc(item.county || "-")}</td><td><button class="button small danger" type="button" data-delete-user="${esc(item.id)}">Delete</button></td></tr>`,
          )
          .join("")
      : '<tr><td colspan="5">No users found.</td></tr>';
    adminUsers.querySelectorAll("[data-delete-user]").forEach((button) => {
      button.addEventListener("click", async () => {
        const id = Number(button.dataset.deleteUser);
        const target = users.find((item) => Number(item.id) === id);
        if (!target || !confirm(`Delete the account for ${target.name}?`)) return;
        try {
          await api("delete-user", {
            method: "POST",
            body: JSON.stringify({ id }),
          });
          showMessage(usersMessage, "User account deleted.", true);
          loadAdminUsers();
        } catch (error) {
          showMessage(usersMessage, error.message);
        }
      });
    });
  };

  async function loadAdminUsers() {
    try {
      const { users } = await api("admin-users");
      renderUsers(users);
    } catch (error) {
      showMessage(usersMessage, error.message);
    }
  }
  loadAdminUsers();
}

const adminAdvisories = document.getElementById("admin-advisories");
const adminFarmerReports = document.getElementById("admin-farmer-reports");
if (adminAdvisories && adminFarmerReports) {
  // Render administrator reports and export the same records as a CSV file.
  let reportData = { advisories: [], farmerReports: [] };
  const reportsMessage = document.getElementById("reports-message");
  const renderAdminReports = () => {
    adminAdvisories.innerHTML = reportData.advisories.length
      ? reportData.advisories
          .map(
            (item) => `
              <tr><td>${esc(item.created_at)}</td><td>${esc(item.farmer_name)}</td><td>${esc(item.crop)} / ${esc(item.stage)}</td>
              <td>${esc(item.county)}</td><td>${esc(item.advice)}</td></tr>`,
          )
          .join("")
      : '<tr><td colspan="5">No advisory requests yet.</td></tr>';
    adminFarmerReports.innerHTML = reportData.farmerReports.length
      ? reportData.farmerReports
          .map(
            (item) => `
              <tr><td>${esc(item.created_at)}</td><td>${esc(item.farmer_name)}</td><td>${esc(item.report_type)}</td>
              <td>${esc(item.crop || "-")} / ${esc(item.stage || "-")}</td><td>${esc(item.rating || "-")}</td><td>${esc(item.content)}</td></tr>`,
          )
          .join("")
      : '<tr><td colspan="6">No farmer progress or feedback reports yet.</td></tr>';
  };
  async function loadAdminReports() {
    try {
      reportData = await api("admin-reports");
      renderAdminReports();
    } catch (error) {
      showMessage(reportsMessage, error.message);
    }
    // Show the latest read-only audit events to administrators.
    const auditTable = document.getElementById("admin-audit-log");
    if (auditTable) {
      api("admin-audit-log")
        .then(({ events }) => {
          auditTable.innerHTML = events.length
            ? events.map((event) => `
                <tr><td>${esc(event.created_at)}</td><td>${esc(event.actor_name || (event.user_id ? "Deleted account" : "Unknown user"))}</td>
                <td>${esc(event.action)}</td><td>${esc(event.details || "-")}</td></tr>`).join("")
            : '<tr><td colspan="4">No activity recorded yet.</td></tr>';
        })
        .catch((error) => {
          auditTable.innerHTML = `<tr><td colspan="4">${esc(error.message)}</td></tr>`;
        });
    }
  }
  const exportButton = document.getElementById("export-reports");
  exportButton?.addEventListener("click", () => {
    const rows = [
      ["Type", "Date", "Farmer", "Email", "Crop", "Stage", "County", "Rating", "Report/advice"],
      ...reportData.advisories.map((item) => [
        "Advisory", item.created_at, item.farmer_name, item.farmer_email,
        item.crop, item.stage, item.county, "", item.advice,
      ]),
      ...reportData.farmerReports.map((item) => [
        item.report_type, item.created_at, item.farmer_name, item.farmer_email,
        item.crop, item.stage, "", item.rating || "", item.content,
      ]),
    ];
    const csv = rows
      .map((row) =>
        row.map((cell) => `"${String(cell ?? "").replace(/"/g, '""')}"`).join(","),
      )
      .join("\r\n");
    const link = document.createElement("a");
    link.href = URL.createObjectURL(new Blob([csv], { type: "text/csv" }));
    link.download = "agro-advisory-reports.csv";
    link.click();
    URL.revokeObjectURL(link.href);
  });
  loadAdminReports();
}
