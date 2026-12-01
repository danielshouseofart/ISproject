# Kenya Agro-Advisory: Simple Code Walkthrough Script

## Opening

“This project is a PHP and MariaDB website that helps farmers request practical crop guidance, submit progress reports and feedback, and lets administrators view accounts and reports. The browser pages are built with HTML and CSS. JavaScript sends form data to PHP API actions. PHP validates the request, checks the user's session and role, reads or writes database records, then returns a result.”

“The advisory assistant is rule-based, not a generative AI model. It matches the farmer's crop, stage, county or question keywords to stored guidance and returns a prepared response with reference links.”

## 1. Prepare the database and reference data

“Before a user opens the application, MariaDB must be running and the `agro_advisory_db` database must exist. The SQL file, `agro_advisory_db.sql`, describes the tables and indexes. The first tables to understand are `users` for accounts, `rules` for approved agricultural guidance, `county_profiles` for broad location context, `agro_advisory_requests` for saved advice, and `farmer_reports` for progress reports and feedback.”

“The file `assets/conn.php` creates a PDO connection to the local database. PDO is the PHP component that lets the application run database queries. The application uses prepared statements for queries that include user-provided values.”

“Next, run `php assets/seed.php` from the command line. `assets/seed.php` is the entry point for setting up reference data. It refuses to run as a web page, loads `assets/agricultural_data.php` and `assets/agricultural_seed.php`, and creates or updates the crop list, stages, county profiles and rules. The data file contains the catalogue; the seed file writes that catalogue into MariaDB.”

## 2. A visitor opens the public home page

“The first browser page is `index.php`. It introduces the platform and links to registration and sign-in. Its appearance comes from `style.css`, which defines the shared colours, buttons, forms, dashboard layout, tables and small-screen layout.”

“A visitor can choose to create an account or sign in. The shared `js/app.js` file is loaded by the pages that need browser interactions.”

## 3. A farmer creates an account

“The registration page is `signup.php`. When the form is submitted, PHP checks the name, email format, minimum password length and consent checkbox. It checks whether the email is already in use, hashes the password with PHP's `password_hash`, and inserts the account with the `farmer` role. It then sends the user to the sign-in page.”

“The role is assigned by the server, not chosen from the registration form. That prevents this registration page from creating an administrator account.”

## 4. A user signs in

“The sign-in page is `login.php`. It finds the account by email and checks the submitted password against the stored password hash using `password_verify`. It also checks that the selected sign-in role matches the account's role.”

“When credentials are correct, PHP regenerates the session ID and stores the signed-in user in the server-side session. The page also stores a display copy of the user's details in browser local storage so the header can show the person's name and role. Local storage is for display; the PHP session and server-side role checks are what protect pages and API actions.”

“The shared guard is in `assets/auth.php`. Pages call `require_role` before displaying protected content. `logout.php` clears the server-side session and redirects to sign-in; the JavaScript sign-out action also removes the browser's cached display profile.”

## 5. The browser JavaScript connects forms to PHP

“The shared JavaScript file is `js/app.js`. It has a small set of common helpers: read the cached profile, escape text before placing it in HTML, show status messages, and send requests to `assets/api.php`.”

“The rest of the file attaches handlers only when the page contains the related form or table. That lets the same JavaScript file support multiple pages without every page needing a separate script.”

## 6. Farmer dashboard and profile

“After a farmer signs in, `farmer-dashboard.php` presents links to the main farmer tasks. The farmer profile page is `farm-profile.php`; it loads that farmer's saved profile from the database and shows the profile and farm fields. Profile updates and photo uploads are submitted to API actions in `assets/api.php`.”

“The browser displays profile details and initials or a saved photo in the shared top bar. The backend still checks the session and uses the signed-in user's ID when reading or updating that person's profile.”

## 7. A farmer requests structured crop advice

“The structured advice form is `request-advisory.php`. It gets its crop, county and stage options from the shared catalogue in `assets/agricultural_data.php`. The farmer also selects seasonal conditions.”

“When the form is sent, `js/app.js` posts its values to the `advisory` action in `assets/api.php`. The API checks that the user is a farmer, validates every selection against the allowed values, and checks consent. It then looks up the county profile and calls `make_advice` to find an approved crop-and-stage rule and combine it with local and weather guidance.”

“If there is no suitable approved rule, the API returns a clear error instead of pretending it found advice. If guidance is available, the API stores the farmer's selections, the generated advice and the source links in `agro_advisory_requests`. The browser then opens `advisory-results.php` with the saved record's ID.”

“`advisory-results.php` is the display shell. JavaScript asks the API for that record. The API checks that the record belongs to the signed-in farmer before returning it. The page displays the advice, the selections and the linked sources.”

## 8. The farmer asks a free-text question

“The conversational page is `chatbot.php`. The farmer enters a text question, and `js/app.js` sends it to the API's `chatbot` action.”

“The API uses keyword matching to recognize topics such as livestock, soil fertility, weather, pests, markets or a supported crop. For a crop question, it also tries to identify the crop, county and stage, then retrieves an approved rule and builds a response from templates. It is not a large language model, does not understand every question, and does not diagnose a disease from text alone. It includes safety limits and suggests contacting local extension staff when specialist judgement is needed.”

## 9. Farmer submits progress and feedback

“The crop progress form and the farmer's report history are on `farmer-reports.php`. The feedback form and feedback history are on `farmer-feedback.php`. Both pages use `js/app.js` to submit to the API's `farmer-report` action and then reload the matching history.”

“The API validates the report type and message length. A progress report must include a crop and stage. Feedback must include a rating from one to five. Each saved row is connected to the signed-in farmer's user ID in the `farmer_reports` table.”

“The API's `my-reports` action returns only rows belonging to the current farmer. The same ownership rule is used for advisory history, displayed by `advisory-history.php`.”

## 10. Administrator tools

“An administrator signs in through the same `login.php` page, but selects the administrator role. After authentication, `admin-dashboard.php` shows the account list. Its JavaScript calls the `admin-users` API action and sends deletions to `delete-user`.”

“The API checks the administrator role before these actions. It refuses to delete the administrator's own account and refuses to delete the last administrator account.”

“Important actions are written to the `audit_log` table through `assets/audit.php`. The log records events such as registration, sign-in, sign-out, profile updates, advice requests, report submissions and account deletion. It avoids recording passwords or full chat/report text. The administrator reports page shows recent entries using the read-only `admin-audit-log` API action.”

“The administrator reports page is `admin-reports.php`. It calls the `admin-reports` action to display advisory results, crop progress and feedback. Its export button turns the loaded report data into a CSV download in the browser.”

“`admin-profile.php` displays and updates the administrator's own profile. The older URLs `knowledge-base.php` and `review-advisory.php` currently redirect to the administrator dashboard; they are not full knowledge-base or advisory-review workflows.”

## 11. How the database fits together

“The `users` table stores account details and password hashes. The `rules` table stores approved guidance. `county_profiles` stores regional context. `agro_advisory_requests` stores each request, its selections, its response and source links. `farmer_reports` stores progress and feedback. The SQL file defines the database structure; the PHP data and seed files populate the reference catalogue.”

“The `audit_log` table is a separate activity history. It records when important events happen and which signed-in user performed them. The log is useful for accountability and for investigating unexpected account or data changes. It does not store passwords or the full contents of farmer reports or chat questions. Administrators can read the latest entries on the Reports page, but the application provides no edit or delete action for audit events.”

## Closing

“The end-to-end path is: the user opens a page, the page's JavaScript sends a request, the PHP API checks the session and role, validates the input, reads or writes MariaDB, and returns JSON for the browser to display. The source comments added to the application point out what each main section does. For a production release, the local XAMPP credentials, demo administrator account and other deployment settings must be replaced with secure deployment configuration.”

## File guide in execution order

| Order | File | Purpose |
|---|---|---|
| 1 | `agro_advisory_db.sql` | Database schema, indexes and sample records |
| 2 | `assets/conn.php` | PDO database connection |
| 3 | `assets/audit.php` | Creates the audit table when needed and writes activity events |
| 4 | `assets/agricultural_data.php` | Crop, stage, county and source catalogue |
| 5 | `assets/agricultural_seed.php` | Creates and populates agricultural reference tables |
| 6 | `assets/seed.php` | Command-line setup entry point |
| 7 | `index.php` and `style.css` | Public landing page and shared presentation |
| 8 | `signup.php` | Farmer registration and password hashing |
| 9 | `login.php`, `assets/auth.php`, `logout.php` | Sign-in, session role checks and sign-out |
| 10 | `js/app.js` | Shared browser interactions and API client |
| 11 | `farmer-dashboard.php`, `farm-profile.php` | Farmer workspace and profile |
| 12 | `request-advisory.php`, `assets/api.php`, `advisory-results.php` | Advice request, rule lookup, storage and result display |
| 13 | `chatbot.php`, `assets/api.php` | Keyword/rule-based chat |
| 14 | `farmer-reports.php`, `farmer-feedback.php`, `advisory-history.php` | Farmer submissions and personal histories |
| 15 | `admin-dashboard.php`, `admin-profile.php`, `admin-reports.php` | Administrator accounts, profile, reports and audit log |
| 16 | `knowledge-base.php`, `review-advisory.php` | Legacy protected redirects to the administrator dashboard |
