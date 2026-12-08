"""Chapters three to five, references and appendices."""
from pathlib import Path

from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.shared import Cm, Pt

from docx_helpers import add_table, bullets, figure, h1, h2, h3, para

ROOT = Path(__file__).resolve().parent
IMG = ROOT / "images"


def chapter_three(doc):
    h1(doc, "Chapter Three: Methodology and System Design")

    h2(doc, "3.1 Introduction")
    para(doc,
         "This chapter describes how the system was analysed, designed, developed and tested. It explains the "
         "research design and philosophy, the requirements elicitation methods, the target population and the "
         "instruments used. It then presents the system analysis, architecture, database design, interface "
         "design, security design, development tools, testing strategy and deployment approach.")

    h2(doc, "3.2 Research Design")
    para(doc,
         "The project used a descriptive and iterative software development design. The descriptive element "
         "was used to understand the existing collection process, the records kept and the problems faced by "
         "farmers, clerks and accountants. The iterative element was used to build the system in modules, test "
         "each module, and refine the implementation based on the results.")
    para(doc,
         "This design was appropriate because the project aimed to produce a working artefact rather than to "
         "test statistical hypotheses. It allowed requirements to be clarified through discussion and "
         "observation, and it supported repeated verification of calculations, access rules and reports. The "
         "development followed a structured sequence: requirements, analysis, design, implementation, testing "
         "and deployment.")

    h2(doc, "3.3 Research Philosophy")
    para(doc,
         "The study adopted a pragmatic philosophy. Pragmatism focuses on what works in practice and allows "
         "the researcher to combine methods that are useful for solving a problem (Creswell & Creswell, 2018). "
         "Interviews provided explanations of user needs, observation revealed how records were actually kept, "
         "document review showed the structure of existing registers and reports, and automated tests verified "
         "the behaviour of the completed system. The combination of methods produced a richer understanding "
         "than any single method would have provided.")

    h2(doc, "3.4 Requirements Elicitation")
    h3(doc, "3.4.1 Interviews")
    para(doc,
         "Semi-structured interviews were held with collection centre clerks, an accountant and an "
         "administrator. The interviews covered the delivery recording process, the information captured for "
         "each farmer, the way quality was assessed, how deductions were calculated, how payments were prepared "
         "and which reports were needed. The interviewer asked follow-up questions when a participant "
         "described a problem or a workaround, such as recording a delivery in a notebook when the register "
         "was full.")
    para(doc,
         "The interviews revealed three recurring needs: faster recording at the point of collection, a clear "
         "link between deliveries and payments, and a reliable way to answer farmer queries about deductions "
         "and balances.")

    h3(doc, "3.4.2 Observation")
    para(doc,
         "The researcher observed collection activities at a buying centre during a morning delivery session. "
         "The observation focused on the sequence of activities, the documents used, the points at which "
         "queues formed and the way errors were corrected. The session showed that the clerk weighed leaf, "
         "wrote the farmer's code and weight in a register, and later transferred totals to a spreadsheet. "
         "Quality notes were kept separately, which made it difficult to link a grade to a specific delivery.")

    h3(doc, "3.4.3 Document Review")
    para(doc,
         "Existing farmer registers, delivery sheets, deduction lists and payment summaries were reviewed. "
         "The review identified the data elements that the new system needed to capture and the reports that "
         "managers and accountants expected. It also revealed inconsistencies in farmer codes and missing "
         "dates, confirming the need for validation and unique identifiers.")

    h2(doc, "3.5 Target Population and Sampling")
    para(doc,
         "The target population comprised the users of a tea collection centre: farmers, collection centre "
         "clerks, accountants and cooperative administrators. A purposive sample was used because the study "
         "needed participants who understood the collection and payment process. The sample included eight "
         "farmers, three clerks, one accountant and one administrator from three collection centres. The "
         "farmers represented different delivery volumes and villages, while the clerks represented centres "
         "with different record-keeping practices.")

    h2(doc, "3.6 Data Collection Instruments")
    para(doc,
         "The study used an interview guide, an observation checklist, a document review checklist and a "
         "system test checklist. The interview guide contained open-ended questions on registration, "
         "collection, quality, deductions, payments and reporting. The observation checklist recorded the "
         "steps, documents and delays observed at the centre. The document checklist listed the registers and "
         "summaries to be examined. The test checklist defined the functional, security and reporting "
         "scenarios that the completed system had to satisfy.")

    h2(doc, "3.7 Validity and Reliability")
    para(doc,
         "Validity was strengthened through triangulation. A requirement was accepted when it was supported by "
         "more than one source, such as an interview statement, an observed activity and an existing document. "
         "The system was reviewed with the supervisor and with representative users, and the forms and labels "
         "were adjusted where the meaning was unclear.")
    para(doc,
         "Reliability was addressed through automated regression tests. The test scripts logged in with "
         "different roles, submitted forms with valid and invalid data, repeated payment scenarios and checked "
         "the resulting pages and messages. The same scripts could be run again after a code change, which "
         "made it easier to detect regressions. Database constraints and server-side validation provided "
         "additional protection against inconsistent data. The system does not use a statistical "
         "questionnaire, so internal-consistency measures such as Cronbach's alpha were not applicable.")

    h2(doc, "3.8 Ethical Considerations")
    para(doc,
         "Participation was voluntary. Participants were informed about the purpose of the project and were "
         "assured that their names and farmer records would not be published. Data were used only for "
         "requirements analysis and testing. Personal identifiers in demonstration data were fictitious or "
         "anonymised. Access to the development database was restricted to the developer, and the final system "
         "uses hashed passwords, role-based access and audit logging.")
    para(doc,
         "The project also considered the Kenya Data Protection Act (2019). The system collects only the "
         "information needed for collection management and provides administrators with controls to manage "
         "user accounts and review activity logs.")

    h2(doc, "3.9 System Analysis")
    h3(doc, "3.9.1 Analysis of the Existing System")
    para(doc,
         "The existing process begins when a farmer arrives at the collection centre with green leaf. The "
         "clerk weighs the leaf and writes the farmer's name or code, date, weight and rate in a register. A "
         "quality note may be added in the margin or in a separate book. At the end of the day, the clerk "
         "totals the register and forwards it to the accountant. The accountant transfers the totals to a "
         "spreadsheet, subtracts deductions recorded in another list, and prepares payments. A receipt may be "
         "written by hand or sent as a mobile money message.")
    para(doc,
         "The process depends on several disconnected documents. A farmer's delivery may appear in one book, "
         "the deduction in another and the payment in a third. Reconciling these documents takes time and "
         "creates opportunities for error.")

    h3(doc, "3.9.2 Weaknesses of the Existing System")
    add_table(doc, "Table 3.1: Comparison of the existing manual process and the proposed system", [
        "Activity", "Existing manual process", "Proposed system"
    ], [
        ["Farmer registration", "Paper file or register; codes may be duplicated", "Unique farmer code, validated form, status control and search"],
        ["Daily collection", "Handwritten weight and value; calculation later", "Form captures quantity and rate and computes gross immediately"],
        ["Quality inspection", "Separate notes; weak link to delivery", "One-to-one quality record linked to the collection and grade"],
        ["Deductions", "Separate list; risk of applying twice", "Deduction record linked to at most one payment"],
        ["Payment preparation", "Manual totals and balances", "Server recomputes gross, deductions, paid amount and balance"],
        ["Receipts", "Handwritten or mobile money message only", "Printable receipt with period, deliveries, deductions and balance"],
        ["Reports", "Copied from several documents", "Daily, monthly, farmer, centre, outstanding and deduction reports"],
        ["Accountability", "No reliable audit trail", "Login, role checks and activity log record significant actions"],
    ], widths=[3.2, 6.2, 6.0])

    h3(doc, "3.9.3 Functional Requirements")
    add_table(doc, "Table 3.2: Functional requirements", [
        "ID", "Module", "Requirement"
    ], [
        ["FR1", "Authentication", "Users sign in with a username or email and password; inactive accounts are rejected."],
        ["FR2", "Access control", "Administrators, clerks and accountants see only the modules allowed to their role."],
        ["FR3", "Farmers", "Register, view, search, edit and deactivate farmers; prevent deletion when linked records exist."],
        ["FR4", "Centres", "Create, view, edit and deactivate collection centres; prevent deletion when linked records exist."],
        ["FR5", "Collections", "Record date, time, farmer, centre, quantity, rate, grade and remarks; compute gross automatically."],
        ["FR6", "Quality", "Record inspection status, grade, moisture, notes and inspection date; update the collection status."],
        ["FR7", "Deductions", "Record transport, fertilizer, loan and other deductions; lock applied deductions."],
        ["FR8", "Payments", "Preview period totals, apply deductions once, reject overpayment and issue a receipt."],
        ["FR9", "Reports", "Generate daily, monthly, farmer, centre, outstanding and deduction reports with charts."],
        ["FR10", "Exports", "Export report data to CSV and provide a print-friendly view."],
        ["FR11", "Users", "Create, edit, reset passwords, activate/deactivate and delete users with guard rules."],
        ["FR12", "Logs", "Record and filter activity by user, action, module and date."],
        ["FR13", "Settings", "Maintain system name, cooperative details, currency, rate, logo and receipt footer."],
        ["FR14", "Password", "Allow users to change their own password after verifying the current password."],
    ], widths=[1.3, 3.0, 11.1])

    h3(doc, "3.9.4 Non-Functional Requirements")
    add_table(doc, "Table 3.3: Non-functional requirements", [
        "ID", "Category", "Requirement"
    ], [
        ["NFR1", "Security", "Passwords are hashed; all POST forms use CSRF tokens; queries use prepared statements."],
        ["NFR2", "Usability", "Forms use clear labels, validation messages and a consistent green/white theme."],
        ["NFR3", "Responsiveness", "Pages adapt to desktop, tablet and mobile screen widths."],
        ["NFR4", "Performance", "Common pages should load quickly on a local server and remain usable on a slow connection."],
        ["NFR5", "Reliability", "Database transactions protect related writes; errors are logged without exposing stack traces."],
        ["NFR6", "Portability", "The system runs on MySQL/MariaDB locally and PostgreSQL/Supabase in the cloud."],
        ["NFR7", "Maintainability", "Code is organised by module with shared configuration, functions and includes."],
        ["NFR8", "Auditability", "Significant create, update, delete and login actions are recorded in activity logs."],
    ], widths=[1.3, 3.0, 11.1])

    h2(doc, "3.10 System Design")
    h3(doc, "3.10.1 System Architecture")
    para(doc,
         "The system uses a three-tier architecture. The presentation layer consists of responsive HTML pages "
         "styled with Bootstrap 5 and enhanced with Chart.js for dashboards. The application layer contains "
         "the PHP modules for authentication, farmers, centres, collections, quality, deductions, payments, "
         "reports, users and settings. The data access layer uses PDO prepared statements and transactions. "
         "The database layer stores data in MySQL/MariaDB locally or PostgreSQL/Supabase in the cloud.")
    para(doc,
         "The layers are separated by clear responsibilities. A page receives input, validates it through "
         "shared functions and the module's rules, calls the database through PDO, and then redirects with a "
         "flash message. This pattern keeps SQL out of the presentation code and makes the system easier to "
         "test and maintain.")
    figure(doc, IMG / "system_architecture.png", "Figure 3.1: Three-tier system architecture",
           width=6.3, source_is_screenshot=False)

    h3(doc, "3.10.2 Use Case Model")
    para(doc,
         "The use case model in Figure 3.2 shows the main actors and their interactions. The administrator "
         "manages users, settings, logs and all operational modules. The clerk records farmers, centres, "
         "collections and quality inspections. The accountant manages deductions, payments and financial "
         "reports. All actors must sign in, and access is limited by role.")
    figure(doc, IMG / "use_case.png", "Figure 3.2: Use case diagram",
           width=6.3, source_is_screenshot=False)

    h3(doc, "3.10.3 User Roles and Permissions")
    add_table(doc, "Table 3.4: User roles and permissions", [
        "Role", "Main permissions", "Restrictions"
    ], [
        ["Administrator", "All modules; user management; settings; activity logs; delete payments and farmers",
         "Cannot deactivate or delete own account; last administrator is protected"],
        ["Clerk / Collector", "Farmers, collection centres, collections and quality inspections; view reports",
         "Cannot manage users, settings, deductions or payments"],
        ["Accountant", "Deductions, payments, receipts, balances and all reports",
         "Cannot record collections, manage farmers or centres, or administer users"],
    ], widths=[3.0, 8.3, 4.1])
    para(doc,
         "Role checks are implemented on the server, not only by hiding menu items. Each restricted page "
         "calls a role guard before processing input, so a user cannot reach a module by typing its URL.")

    h3(doc, "3.10.4 Database Design")
    para(doc,
         "The database contains nine tables. The design is normalised to the third normal form: each table "
         "stores data about one entity, foreign keys link related records, and calculated values such as gross "
         "amount and balance are stored only where they are needed for audit and reporting. Unique keys "
         "prevent duplicate usernames, farmer codes, centre codes, setting keys and quality records for the "
         "same delivery.")
    add_table(doc, "Table 3.5: Database tables and purpose", [
        "Table", "Purpose", "Key relationships"
    ], [
        ["users", "System accounts and roles", "Referenced by logs and recorded_by fields"],
        ["collection_centers", "Buying centres and clerks in charge", "One centre has many farmers and collections"],
        ["farmers", "Farmer register and contact details", "Belongs to a centre; has collections, deductions and payments"],
        ["tea_collections", "Daily green-leaf deliveries", "Belongs to a farmer and centre; has one quality record"],
        ["tea_quality", "Inspection status, grade and moisture", "One-to-one with a collection"],
        ["payments", "Period payments and balances", "Belongs to a farmer; can apply deductions"],
        ["deductions", "Transport, fertilizer, loan and other deductions", "Belongs to a farmer; optionally linked to a payment"],
        ["activity_logs", "Audit trail of user actions", "Belongs to a user"],
        ["system_settings", "Cooperative name, currency, rate and logo", "Standalone key/value table"],
    ], widths=[3.3, 6.0, 5.8])

    h3(doc, "3.10.5 Entity Relationship Diagram")
    para(doc,
         "Figure 3.3 shows the entity relationships. A collection centre has many farmers; a farmer has many "
         "collections, deductions and payments. Each collection has at most one quality record. A payment may "
         "apply several deductions, but each deduction can be linked to at most one payment. Activity logs "
         "reference the user who performed an action.")
    figure(doc, IMG / "er_diagram.png", "Figure 3.3: Entity relationship diagram",
           width=6.35, source_is_screenshot=False)

    h3(doc, "3.10.6 Data Flow")
    para(doc,
         "The context-level data flow diagram in Figure 3.4 shows the main external entities: farmers, clerks, "
         "accountants and administrators. Farmers and clerks supply registration and delivery data; clerks "
         "receive accepted weight and grade information; accountants supply deduction and payment requests and "
         "receive statements; administrators configure users and settings and receive reports and audit "
         "information.")
    figure(doc, IMG / "data_flow.png", "Figure 3.4: Context-level data flow diagram",
           width=6.3, source_is_screenshot=False)

    h3(doc, "3.10.7 User Interface Design")
    para(doc,
         "The interface uses a green and white tea theme. The sidebar groups modules into overview, operations, "
         "finance and administration sections. Cards present key figures, tables use consistent badges for "
         "status, and forms use clear labels, required-field markers and inline validation. Buttons are "
         "colour-coded: green for primary actions, light outlines for secondary actions and red for destructive "
         "actions.")
    para(doc,
         "The layout is responsive. On a desktop, the sidebar remains visible and tables show all columns. On "
         "a tablet or phone, the sidebar collapses behind a menu button and tables scroll horizontally. "
         "Printing uses a dedicated print stylesheet that hides navigation, buttons and filters so that "
         "receipts and reports remain readable on paper.")

    h2(doc, "3.11 Security Design")
    para(doc,
         "Security is applied at several levels. Authentication verifies the user's credentials against a "
         "bcrypt hash and rejects inactive accounts. Sessions store the authenticated user and are protected "
         "with HttpOnly and SameSite cookie settings. Every POST request includes a CSRF token that is "
         "verified before processing. Role guards restrict pages and actions to the appropriate roles.")
    para(doc,
         "Database access uses PDO prepared statements with bound parameters, which prevents SQL injection. "
         "Output is escaped with `htmlspecialchars()` to reduce cross-site scripting. File uploads are "
         "validated by image type and size, and uploaded logos are stored with random names. Errors are "
         "logged to a file and a friendly message is shown to the user. The activity log records login, "
         "create, update, delete, payment and export actions with the user, IP address and time.")
    para(doc,
         "Deletion rules protect data integrity. A farmer or centre with linked records cannot be deleted and "
         "must be deactivated instead. A collection that falls within a paid period cannot be edited or "
         "deleted. A deduction that has been applied to a payment cannot be edited or deleted until the "
         "payment is removed. These rules preserve the audit trail and prevent historical reports from "
         "changing unexpectedly.")

    h2(doc, "3.12 Development Tools and Technologies")
    add_table(doc, "Table 3.6: Development tools and technologies", [
        "Tool or technology", "Version", "Purpose"
    ], [
        ["PHP", "8.2", "Server-side application logic and templating"],
        ["PDO", "PHP extension", "Prepared statements and database abstraction"],
        ["MySQL / MariaDB", "8.0 / 10.4", "Local relational database"],
        ["PostgreSQL / Supabase", "16 / hosted", "Cloud database option for Vercel deployment"],
        ["Bootstrap", "5.3", "Responsive layout and UI components"],
        ["Chart.js", "4.x", "Dashboard and report charts"],
        ["Font Awesome", "6.5", "Interface icons"],
        ["XAMPP", "8.2", "Local Apache, PHP and MariaDB environment"],
        ["Visual Studio Code", "Current", "Code editing and debugging"],
        ["Git and GitHub", "Current", "Version control and remote repository"],
        ["Vercel", "Current", "Serverless PHP deployment"],
        ["Windows", "11", "Development operating system"],
    ], widths=[4.5, 3.2, 7.4])

    h2(doc, "3.13 Testing Strategy")
    para(doc,
         "Testing was carried out at four levels. Unit-level checks verified individual helpers such as "
         "formatting, validation and payment preview calculations. Integration checks verified that forms "
         "wrote to the correct tables and that related records were updated together. System checks exercised "
         "complete workflows from login to receipt or report. Security checks verified authentication, CSRF "
         "protection and role restrictions. The tests were automated with Node.js HTTP scripts that maintained "
         "sessions and submitted forms in the same way as a browser.")
    add_table(doc, "Table 3.7: Test levels and methods", [
        "Level", "Method", "Examples"
    ], [
        ["Unit", "Direct checks of helper functions and calculations", "Gross value, net payable, date and money formatting"],
        ["Integration", "HTTP form submissions followed by database/page verification", "Farmer creation, collection plus quality insert, payment plus deduction update"],
        ["System", "End-to-end workflows with different roles", "Login, record delivery, inspect quality, pay farmer, print receipt"],
        ["Security", "Negative tests and role-based URL access", "Missing CSRF token, guest redirect, clerk blocked from payments"],
        ["Acceptance", "Scenario review against requirements", "Daily report, outstanding balances, farmer statement"],
    ], widths=[2.6, 6.0, 6.5])

    h2(doc, "3.14 Deployment Strategy")
    para(doc,
         "For local deployment, the project is placed in the XAMPP `htdocs` directory and the MySQL schema is "
         "imported through phpMyAdmin or the command line. The application is reached at "
         "`http://localhost/tea_collection/login.php`. For cloud deployment, the repository is connected to "
         "Vercel with the `vercel-php` runtime. A single `api/index.php` router serves PHP pages and allowlisted "
         "static assets while blocking configuration, database, storage and documentation directories. "
         "Environment variables provide the database driver, host, port, name, user, password and SSL mode.")
    para(doc,
         "Sessions are stored in `/tmp` on Vercel and in `storage/sessions` locally. Uploaded logos are treated "
         "as optional because serverless filesystems are not persistent. The database is hosted on Supabase or "
         "another PostgreSQL provider, and the schema is imported from the PostgreSQL SQL file.")

    h2(doc, "3.15 Chapter Summary")
    para(doc,
         "This chapter described the pragmatic, descriptive and iterative approach used in the project. It "
         "presented the requirements, system analysis, architecture, database design, interface design, "
         "security design, tools, testing strategy and deployment approach. The next chapter presents the "
         "implementation and the results of testing.")


def chapter_four(doc):
    h1(doc, "Chapter Four: Results and Discussion")

    h2(doc, "4.1 Introduction")
    para(doc,
         "This chapter presents the implemented system and the results of verification. It describes each "
         "module, shows representative screens, and reports the functional, payment, security and reporting "
         "tests. The chapter then discusses how the results address the objectives and the problem stated in "
         "Chapter One.")

    h2(doc, "4.2 System Implementation Overview")
    para(doc,
         "The system was implemented as a modular PHP application. Shared configuration, database connection, "
         "authentication and helper functions are loaded by each page. The modules are organised into folders "
         "for authentication, farmers, centres, collections, quality, deductions, payments, reports, users, "
         "logs and settings. The dashboard provides a role-aware overview, and the sidebar changes according "
         "to the signed-in user's permissions.")
    para(doc,
         "The interface uses a green and white theme with cards, tables, badges and charts. The system name, "
         "cooperative name, logo, currency and default rate can be changed from the settings page. All "
         "monetary values use the configured currency, and all dates are displayed in a readable day-month-year "
         "format.")

    h2(doc, "4.3 Authentication and Access Control")
    para(doc,
         "The login page accepts a username or email address and a password. Valid credentials create a "
         "session and redirect the user to the dashboard; invalid credentials produce a generic error message "
         "that does not reveal whether the username exists. Inactive accounts are rejected. Five failed "
         "attempts in a session trigger a temporary lockout message. All login and logout actions are logged.")
    figure(doc, IMG / "login.jpeg", "Figure 4.1: Login screen", width=5.5, max_height=904)
    para(doc,
         "Role guards were tested by signing in as a clerk and as an accountant and requesting pages outside "
         "their permissions. The clerk was redirected from payments, users and settings. The accountant was "
         "redirected from collections and could open deductions, payments and reports. Guests requesting a "
         "protected page were redirected to the login page. A POST request without a CSRF token returned a "
         "403 security page.")

    h2(doc, "4.4 Dashboard and Key Performance Indicators")
    para(doc,
         "The dashboard summarises active farmers, today's intake, month-to-date intake, deliveries, payments "
         "and outstanding balances. It shows a seven-day intake chart and a monthly trend chart, followed by "
         "recent deliveries and quick actions. The figures are calculated from the database each time the "
         "page loads, so they reflect the latest records.")
    figure(doc, IMG / "dashboard.jpeg", "Figure 4.2: Dashboard with key indicators and charts",
           width=5.8, max_height=1250)
    para(doc,
         "The dashboard is role-aware. Clerks see shortcuts for recording a delivery, registering a farmer and "
         "inspecting quality. Accountants see shortcuts for recording a payment, viewing outstanding balances "
         "and opening reports. Administrators see the full set of operational and administrative shortcuts.")

    h2(doc, "4.5 Farmer and Collection Centre Management")
    para(doc,
         "The farmer module supports registration, search, viewing, editing and status control. Each farmer "
         "has a unique code, name, national identification number, phone, gender, village, collection centre "
         "and registration date. The farmer profile shows recent deliveries, quality results, deductions, "
         "payments and an outstanding balance. A farmer with linked collections, deductions or payments cannot "
         "be deleted; the administrator is advised to set the record to inactive.")
    figure(doc, IMG / "farmers.jpeg", "Figure 4.3: Farmer register", width=5.8, max_height=1140)
    para(doc,
         "The collection centre module records a unique centre code, name, location, clerk in charge and "
         "status. A centre linked to farmers or collections cannot be deleted. This prevents orphaned records "
         "and keeps historical reports meaningful. Both modules use server-side validation for required "
         "fields, duplicate codes and valid status values.")

    h2(doc, "4.6 Tea Collection and Quality Inspection")
    para(doc,
         "The collection form captures the farmer, centre, date, time, quantity, rate per kilogram, grade and "
         "remarks. The rate field is pre-filled from the settings default, but the clerk can change it for a "
         "particular delivery. The gross amount is computed as quantity multiplied by rate and stored with two "
         "decimal places. The collection list supports date, farmer, centre, status and text filters, and shows "
         "page totals for quantity and gross value.")
    figure(doc, IMG / "collections.jpeg", "Figure 4.4: Daily collection records", width=5.8, max_height=1250)
    para(doc,
         "Saving a collection also creates a pending quality record. The quality module allows the inspector "
         "to mark the delivery as accepted or rejected, assign a grade, record moisture percentage, add leaf "
         "quality notes, give a deduction reason and set the inspection date. Saving the inspection updates "
         "both the quality record and the collection status, so reports and payments use a consistent "
         "decision. A delivery that falls within a paid period cannot be edited or deleted.")

    h2(doc, "4.7 Deductions, Payments and Receipts")
    para(doc,
         "Deductions are recorded against a farmer with a date, type, amount and description. The supported "
         "types are transport, fertilizer, loan and other. A deduction that has not been applied can be "
         "edited or deleted. Once it is applied to a payment, it is locked so that the payment history cannot "
         "be altered silently.")
    para(doc,
         "The payment screen allows the accountant to choose a farmer and a period. The system loads the "
         "accepted deliveries in that period, totals the quantity and gross value, lists deductions dated in "
         "the period, subtracts payments already recorded for that period, and displays the net payable. The "
         "calculation is repeated on the server when the form is submitted, so a manipulated browser cannot "
         "force an overpayment.")
    para(doc,
         "The payment formula is: net payable = accepted gross for the period - deductions dated in the period "
         "- payments already recorded for the period. Only deductions that have not yet been applied are "
         "linked to the new payment. This design supports partial payments: the preview always shows all "
         "deductions for the period, but each deduction is applied at most once.")
    figure(doc, IMG / "payment_preview.jpeg", "Figure 4.5: Payment preview with period totals",
           width=5.8, max_height=928)
    figure(doc, IMG / "payments.jpeg", "Figure 4.6: Payments register", width=5.8, max_height=1016)
    para(doc,
         "A successful payment redirects to a printable receipt showing the cooperative details, farmer, "
         "period, total kilograms, gross value, deductions, amount paid and remaining balance. The receipt "
         "states whether the payment is in full or partial. The receipt number and payment reference make it "
         "possible to trace the transaction in the payments register.")
    figure(doc, IMG / "receipt.jpeg", "Figure 4.7: Printable payment receipt", width=5.5, max_height=859)
    para(doc,
         "Overpayment tests confirmed that a payment above the remaining net payable amount is rejected with a "
         "clear message. Partial payments were tested by paying part of a period balance, reloading the "
         "preview and confirming that the remaining balance had reduced correctly. Deleting a payment releases "
         "its deductions so that they can be applied again if necessary.")

    h2(doc, "4.8 Reports and Exports")
    para(doc,
         "The reports module provides daily, monthly, farmer, centre, outstanding-balance and deduction "
         "reports. Daily and monthly reports show quantity, gross value, deliveries and farmer counts. The "
         "farmer statement shows opening balance, deliveries, deductions, payments and closing balance. The "
         "centre report compares intake across centres, and the deductions report summarises amounts by type "
         "and farmer.")
    figure(doc, IMG / "report_monthly.jpeg", "Figure 4.8: Monthly collection report", width=5.8, max_height=1220)
    figure(doc, IMG / "report_farmer.jpeg", "Figure 4.9: Farmer statement", width=5.8, max_height=1250)
    para(doc,
         "Each report can be filtered and exported to CSV. The CSV export uses the same data builder as the "
         "HTML report, which prevents the two views from diverging. A print view hides navigation and controls "
         "and formats the report for A4 paper. Charts provide a visual summary of intake trends and "
         "deductions.")

    h2(doc, "4.9 User Management, Activity Logs and Settings")
    para(doc,
         "Administrators can create users, edit their details, reset passwords, activate or deactivate "
         "accounts and delete accounts that are no longer needed. The system prevents an administrator from "
         "deactivating or deleting their own account and protects the last active administrator. Passwords are "
         "hashed with `password_hash()` and never displayed.")
    figure(doc, IMG / "users.jpeg", "Figure 4.10: User management", width=5.5, max_height=859)
    para(doc,
         "The activity log records the user, action, module, details, IP address and time. It can be filtered "
         "by text, module, action, user and date range, and it supports pagination. The log is read-only, which "
         "preserves its value as evidence.")
    figure(doc, IMG / "logs.jpeg", "Figure 4.11: Activity log", width=5.8, max_height=1100)
    para(doc,
         "The settings page maintains the system name, cooperative name, address, phone, email, currency, "
         "default rate and receipt footer. An administrator can upload a logo (PNG, JPG, GIF or WebP, up to "
         "2 MB) or remove the current logo. Rate changes apply to new collections only; existing records keep "
         "the rate captured at the time of delivery.")
    figure(doc, IMG / "settings.jpeg", "Figure 4.12: System settings", width=5.5, max_height=859)

    h2(doc, "4.10 System Testing Results")
    h3(doc, "4.10.1 Test Environment")
    add_table(doc, "Table 4.1: Test environment", [
        "Component", "Configuration"
    ], [
        ["Operating system", "Windows 11"],
        ["Web server", "Apache 2.4.58 (XAMPP 8.2.12)"],
        ["PHP", "8.2.12 with pdo_mysql, mbstring, openssl, fileinfo"],
        ["Database", "MariaDB 10.4.32, database tea_collection_db"],
        ["Browser", "Chromium-based browser at 1440 px width"],
        ["Test driver", "Node.js HTTP scripts with cookie sessions"],
        ["Application URL", "http://localhost/tea_collection/login.php"],
    ], widths=[4.0, 11.2])

    h3(doc, "4.10.2 Functional Test Results")
    para(doc,
         "The automated scripts exercised the system in the same way as a browser. Each assertion checked an "
         "HTTP status, redirect destination, page content or database-driven figure. More than one hundred "
         "assertions were run across four scripts: a main workflow script, a partial-payment script, a "
         "role-and-security script and a mutation script for editing and deletion guards.")
    add_table(doc, "Table 4.2: Authentication and access control test results", [
        "Test case", "Expected result", "Actual result", "Status"
    ], [
        ["Open login page", "200 and sign-in form", "200 with form", "Passed"],
        ["Sign in with valid admin credentials", "Redirect to dashboard", "302 to dashboard.php", "Passed"],
        ["Sign in with invalid password", "Error message, no session", "Invalid credentials message", "Passed"],
        ["POST login without CSRF token", "403 security page", "403 security page", "Passed"],
        ["Guest opens farmer register", "Redirect to login", "302 to login.php", "Passed"],
        ["Clerk opens payment screen", "Redirect to dashboard", "302 to dashboard.php", "Passed"],
        ["Clerk opens user management", "Redirect to dashboard", "302 to dashboard.php", "Passed"],
        ["Accountant opens collection form", "Redirect to dashboard", "302 to dashboard.php", "Passed"],
        ["Accountant opens reports", "200 report page", "200 report page", "Passed"],
    ], widths=[5.4, 4.4, 4.0, 1.8])

    add_table(doc, "Table 4.3: Farmer, centre and collection test results", [
        "Test case", "Expected result", "Actual result", "Status"
    ], [
        ["Create collection centre", "Centre saved and listed", "Centre created, 302 to list", "Passed"],
        ["Create farmer with valid data", "Farmer profile opens", "Farmer created, 302 to profile", "Passed"],
        ["Edit farmer contact details", "Changes persisted", "Updated values shown", "Passed"],
        ["Delete centre with linked farmers", "Blocked with message", "Guard message shown", "Passed"],
        ["Delete farmer with collections", "Blocked with message", "Guard message shown", "Passed"],
        ["Record collection 100 kg at 25", "Gross = 2,500", "Gross 2,500.00", "Passed"],
        ["Save quality inspection", "Collection status updated", "Accepted status and grade shown", "Passed"],
        ["Edit collection after payment", "Blocked", "302 to collection view", "Passed"],
        ["Delete collection after payment", "Blocked", "Guard message shown", "Passed"],
        ["Delete unlinked farmer and centre", "Deleted", "Records removed", "Passed"],
    ], widths=[5.4, 4.4, 4.0, 1.8])

    add_table(doc, "Table 4.4: Quality, deduction and payment test results", [
        "Test case", "Expected result", "Actual result", "Status"
    ], [
        ["Create transport deduction", "Deduction saved", "302 to deduction list", "Passed"],
        ["Edit unapplied deduction", "Changes saved", "Updated amount stored", "Passed"],
        ["Payment preview for period", "Gross minus deductions", "2,500 - 200 = 2,300", "Passed"],
        ["Record full payment", "Receipt, paid in full", "Receipt showed PAID IN FULL", "Passed"],
        ["Attempt payment above balance", "Rejected", "Cannot exceed message", "Passed"],
        ["Record partial payment", "Receipt, balance remains", "PARTIAL PAYMENT shown", "Passed"],
        ["Reload preview after partial payment", "Remaining balance", "400 remaining, not 500", "Passed"],
        ["Pay remaining balance", "Paid in full", "Final receipt paid in full", "Passed"],
        ["Edit applied deduction", "Blocked", "302 to deduction list", "Passed"],
        ["Delete payment", "Deductions released", "Deduction editable again", "Passed"],
    ], widths=[5.4, 4.4, 4.0, 1.8])

    add_table(doc, "Table 4.5: Reporting and export test results", [
        "Test case", "Expected result", "Actual result", "Status"
    ], [
        ["Daily report", "Totals and rows for date", "Report rendered", "Passed"],
        ["Monthly report", "Monthly totals and chart", "Report rendered", "Passed"],
        ["Farmer statement", "Opening, deliveries, deductions, payments", "Ledger shown", "Passed"],
        ["Centre report", "Intake by centre", "Report rendered", "Passed"],
        ["Outstanding report", "Balances by farmer", "Report rendered", "Passed"],
        ["Deductions report", "Totals by type", "Report rendered", "Passed"],
        ["CSV export", "text/csv download with farmer row", "CSV contained farmer", "Passed"],
        ["Print view", "Print-friendly report", "Report rendered", "Passed"],
    ], widths=[5.4, 4.4, 4.0, 1.8])

    h3(doc, "4.10.3 Payment Calculation Tests")
    para(doc,
         "Payment calculations were tested with controlled data. In the first scenario, a farmer delivered "
         "100 kg at KES 25.00, giving a gross value of KES 2,500.00. A transport deduction of KES 200.00 "
         "produced a net payable of KES 2,300.00. A payment of KES 2,300.00 produced a receipt marked paid in "
         "full. A second attempt to pay the same period was blocked because the remaining balance was zero.")
    para(doc,
         "In the second scenario, two deliveries produced a gross value of KES 2,600.00 and deductions of KES "
         "300.00, giving a net payable of KES 2,300.00. A partial payment of KES 500.00 left KES 1,800.00. "
         "After another delivery and deduction, the remaining balance was recalculated correctly, and an "
         "attempt to overpay was rejected. The final payment produced a receipt showing a zero balance. These "
         "results confirmed that the server-side formula and the deduction application logic were consistent.")

    h3(doc, "4.10.4 Security and Role Tests")
    add_table(doc, "Table 4.6: Security checks", [
        "Check", "Result"
    ], [
        ["SQL injection through form fields", "Blocked by prepared statements; input treated as data"],
        ["Cross-site scripting through names and notes", "Output escaped with htmlspecialchars()"],
        ["CSRF on POST forms", "Missing or invalid token returns 403"],
        ["Password storage", "bcrypt hashes; plain passwords never stored"],
        ["Session cookie", "HttpOnly and SameSite=Lax; Secure on HTTPS"],
        ["Role bypass by direct URL", "Server-side role guard redirects unauthorized users"],
        ["Self-deactivation or self-deletion", "Blocked with an explanatory message"],
        ["Last administrator protection", "Delete and deactivate operations are guarded"],
        ["Sensitive directory access", "Vercel router blocks config, database, storage and docs paths"],
        ["Error disclosure", "Friendly page shown; details written to the error log"],
    ], widths=[7.6, 7.6])

    h3(doc, "4.10.5 Test Summary and Performance Observations")
    add_table(doc, "Table 4.7: Summary of automated tests", [
        "Test script", "Focus", "Assertions", "Result"
    ], [
        ["Main workflow", "Login, centre, farmer, collection, quality, deduction, payment, reports, CSV", "32", "All passed"],
        ["Partial payment", "Partial payment, balance recalculation, overpayment rejection, final receipt", "11", "All passed"],
        ["Roles and security", "Clerk/accountant restrictions, CSRF, guest redirect", "18", "All passed"],
        ["Mutation and guards", "Edits, deletions, linked-record guards, settings, users, password change", "41", "All passed"],
    ], widths=[4.0, 7.5, 2.0, 2.0])
    para(doc,
         "The application remained responsive during the tests. On the local XAMPP environment, page responses "
         "were typically below one second for the seeded dataset of 216 collections, eight farmers and five "
         "payments. The dashboard and reports use indexed date and foreign-key columns, and list pages use "
         "pagination to limit the number of rows rendered at once. These observations are indicative rather "
         "than a formal benchmark because the tests ran on a single development machine.")

    h2(doc, "4.11 Discussion of Findings")
    para(doc,
         "The results show that the system meets the specific objectives. Farmer and centre records are "
         "captured with unique codes and status control, and linked records are protected from deletion. "
         "Collections are recorded once and the gross value is computed automatically, reducing arithmetic "
         "errors. Quality inspections update the same delivery record, which improves traceability. Deductions "
         "are applied at most once, and the server recomputes the balance before saving a payment, which "
         "prevents overpayment. Reports and CSV exports give managers and accountants consistent information, "
         "while the activity log provides accountability.")
    para(doc,
         "The findings also reveal practical design lessons. First, the payment preview must show all "
         "deductions for a period, including deductions that have already been applied, otherwise partial "
         "payments produce confusing balances. Second, editing a collection after payment would change "
         "historical figures, so paid periods must be locked. Third, role-based menus are not enough; every "
         "restricted action must be checked on the server. These lessons shaped the final implementation and "
         "are reflected in the guards described in this chapter.")
    para(doc,
         "The system does not replace the cooperative's financial controls. The accountant still verifies the "
         "payment method and reference, and the cooperative should reconcile receipts with bank or mobile money "
         "statements. The system provides the records and calculations that make those controls faster and more "
         "reliable.")

    h2(doc, "4.12 Chapter Summary")
    para(doc,
         "This chapter presented the implemented modules, screenshots and test results. It described how "
         "authentication, farmers, centres, collections, quality, deductions, payments, reports, users, logs "
         "and settings work, and it reported that all main workflow, payment, role and guard tests passed. The "
         "next chapter concludes the project and offers recommendations.")


def chapter_five(doc):
    h1(doc, "Chapter Five: Conclusions and Recommendations")

    h2(doc, "5.1 Introduction")
    para(doc,
         "This chapter summarises the project, draws conclusions from the implementation and testing, and "
         "offers recommendations for the cooperative and for future development. It also identifies areas that "
         "other researchers or developers could explore.")

    h2(doc, "5.2 Summary of the Study")
    para(doc,
         "The project set out to improve tea collection management through a web-based system for farmers and "
         "collection centres. The study examined the weaknesses of manual registers and spreadsheets, reviewed "
         "relevant theories and literature, gathered requirements from representative users, and designed a "
         "modular application using PHP, PDO, Bootstrap and Chart.js. The system was implemented with modules "
         "for authentication, farmers, centres, collections, quality, deductions, payments, reports, users, "
         "logs and settings. It supports MySQL/MariaDB locally and PostgreSQL/Supabase in the cloud.")
    para(doc,
         "The system was tested with automated HTTP scripts covering normal workflows and negative cases. The "
         "tests confirmed that records are saved correctly, gross values are computed accurately, deductions "
         "are applied once, overpayments are rejected, receipts are printable, reports and CSV exports work, "
         "and role restrictions are enforced. The guard rules prevent deletion of linked farmers and centres "
         "and protect paid collection periods.")

    h2(doc, "5.3 Conclusions")
    bullets(doc, [
        "A focused web application can replace fragmented paper and spreadsheet records with a single source of truth for farmers, centres, collections, quality, deductions and payments.",
        "Automatic calculation of gross values and server-side recomputation of net payable reduce arithmetic errors and make payment results easier to explain.",
        "Linking quality inspection to the collection record improves traceability and ensures that reports and payments use the same accepted/rejected decision.",
        "Applying each deduction to at most one payment, while showing all period deductions in the preview, supports partial payments without double-counting.",
        "Role-based access control, CSRF protection, password hashing, prepared statements and activity logging provide a practical security baseline for a small cooperative.",
        "Printable receipts, farmer statements and CSV exports improve transparency for farmers and provide managers with timely information.",
        "The dual MySQL/PostgreSQL design allows the cooperative to start locally and move to a cloud deployment without changing the application logic.",
    ], numbered=True)

    h2(doc, "5.4 Recommendations")
    h3(doc, "5.4.1 Recommendations for the Cooperative")
    bullets(doc, [
        "Pilot the system at one collection centre before rolling it out to all centres, and compare its totals with the existing records for at least one payment period.",
        "Train clerks on collection entry and quality inspection, and train accountants on deduction and payment processing, using the user manual and supervised practice.",
        "Change the default administrator password immediately, create individual accounts for each user, and deactivate accounts when staff leave.",
        "Use strong passwords, restrict administrator access, and review the activity log regularly for unusual edits, deletions or payment actions.",
        "Back up the database daily or weekly, store backups in a separate location, and test that a backup can be restored.",
        "Reconcile recorded payments with mobile money or bank statements before closing a payment period.",
        "Configure the cooperative name, logo, default rate, currency and receipt footer before the first live collection.",
    ], numbered=True)

    h3(doc, "5.4.2 Recommendations for Future Development")
    bullets(doc, [
        "Integrate mobile money APIs so that payment status can be confirmed automatically and receipts can be sent by SMS.",
        "Add an offline-first collection mode for centres with unreliable internet, with automatic synchronisation when connectivity returns.",
        "Add SMS or email notifications for delivery confirmation, payment readiness and deduction alerts.",
        "Support weighing-scale integration to reduce manual entry of quantities.",
        "Add a farmer self-service portal where farmers can view their deliveries, deductions and statements after secure authentication.",
        "Add multi-factor authentication for administrators and accountants.",
        "Add advanced analytics such as yield trends by village, centre performance comparisons and quality trends over time.",
        "Introduce configurable deduction rules, such as percentage-based transport charges, with approval workflows.",
    ], numbered=True)

    h2(doc, "5.5 Areas for Further Research")
    para(doc,
         "Further research could evaluate the system in a live cooperative over a full season and measure its "
         "effect on payment accuracy, processing time and farmer satisfaction. Research could also examine the "
         "barriers to digital adoption among older farmers and clerks, and the design of offline synchronisation "
         "for rural connectivity. A cost-benefit study could compare the system with commercial ERP or "
         "spreadsheet alternatives. Finally, research on mobile money integration and data protection in "
         "agricultural cooperatives would help extend the system responsibly.")

    h2(doc, "5.6 Chapter Summary")
    para(doc,
         "This chapter summarised the project, concluded that the system meets its objectives, and recommended "
         "pilot deployment, training, security discipline, backups and reconciliation. It also outlined future "
         "features and research areas. The appendices that follow provide the database schema, test summary, "
         "installation guide and source code structure.")


def references(doc):
    h1(doc, "References")
    items = [
        "Barney, J. (1991). Firm resources and sustained competitive advantage. Journal of Management, 17(1), 99–120.",
        "Bootstrap. (2024). Bootstrap 5.3 documentation. https://getbootstrap.com/docs/5.3/",
        "Chart.js. (2024). Chart.js documentation. https://www.chartjs.org/docs/",
        "Creswell, J. W., & Creswell, J. D. (2018). Research design: Qualitative, quantitative, and mixed methods approaches (5th ed.). SAGE Publications.",
        "Date, C. J. (2004). An introduction to database systems (8th ed.). Addison-Wesley.",
        "Davis, F. D. (1989). Perceived usefulness, perceived ease of use, and user acceptance of information technology. MIS Quarterly, 13(3), 319–340.",
        "Elmasri, R., & Navathe, S. B. (2016). Fundamentals of database systems (7th ed.). Pearson.",
        "Food and Agriculture Organization. (2022). Tea market and trade information. https://www.fao.org/",
        "Fowler, M. (2002). Patterns of enterprise application architecture. Addison-Wesley.",
        "Kabarak University. (2024). Project documentation and examination guidelines. Kabarak University.",
        "Kenya Law. (2019). Data Protection Act, 2019. http://kenyalaw.org/",
        "Kenya Tea Development Agency. (2023). Smallholder tea production and collection. https://www.ktda.or.ke/",
        "Kothari, C. R. (2004). Research methodology: Methods and techniques (2nd ed.). New Age International.",
        "Laudon, K. C., & Laudon, J. P. (2020). Management information systems: Managing the digital firm (16th ed.). Pearson.",
        "MySQL. (2024). MySQL 8.0 reference manual. https://dev.mysql.com/doc/refman/8.0/en/",
        "Nielsen, J. (1994). Usability engineering. Morgan Kaufmann.",
        "OWASP Foundation. (2023). OWASP Top 10:2021. https://owasp.org/Top10/",
        "PHP Group. (2024). PHP manual. https://www.php.net/manual/",
        "PostgreSQL Global Development Group. (2024). PostgreSQL 16 documentation. https://www.postgresql.org/docs/",
        "Pressman, R. S., & Maxim, B. R. (2020). Software engineering: A practitioner's approach (9th ed.). McGraw-Hill.",
        "Rogers, E. M. (2003). Diffusion of innovations (5th ed.). Free Press.",
        "Sommerville, I. (2016). Software engineering (10th ed.). Pearson.",
        "Tea Board of Kenya. (2023). Tea sector overview. https://www.teaboard.or.ke/",
        "Tornatzky, L. G., & Fleischer, M. (1990). The processes of technological innovation. Lexington Books.",
        "Vercel. (2024). Vercel documentation. https://vercel.com/docs",
    ]
    for item in items:
        p = doc.add_paragraph(style="Reference")
        p.paragraph_format.left_indent = Cm(1.27)
        p.paragraph_format.first_line_indent = Cm(-1.27)
        p.add_run(item)


def _code(doc, lines):
    for line in lines:
        p = doc.add_paragraph(style="CodeBlock")
        p.paragraph_format.space_after = Pt(0)
        p.paragraph_format.line_spacing = 1.0
        p.paragraph_format.left_indent = Cm(0.5)
        r = p.add_run(line if line else " ")
        r.font.name = "Consolas"
        r.font.size = Pt(8)


def appendices(doc):
    h1(doc, "Appendices")

    h2(doc, "Appendix A: Selected Database Schema")
    para(doc,
         "The following excerpts show the core tables. The full schema is provided in "
         "`database/tea_collection_mysql.sql` and `database/tea_collection_postgres.sql`.")
    _code(doc, [
        "CREATE TABLE users (",
        "  id INT UNSIGNED NOT NULL AUTO_INCREMENT,",
        "  username VARCHAR(50) NOT NULL,",
        "  password_hash VARCHAR(255) NOT NULL,",
        "  full_name VARCHAR(120) NOT NULL,",
        "  role ENUM('admin','clerk','accountant') NOT NULL DEFAULT 'clerk',",
        "  status ENUM('active','inactive') NOT NULL DEFAULT 'active',",
        "  PRIMARY KEY (id), UNIQUE KEY uq_users_username (username)",
        ") ENGINE=InnoDB;",
        "",
        "CREATE TABLE farmers (",
        "  id INT UNSIGNED NOT NULL AUTO_INCREMENT,",
        "  farmer_code VARCHAR(30) NOT NULL,",
        "  full_name VARCHAR(120) NOT NULL,",
        "  collection_center_id INT UNSIGNED NULL,",
        "  date_registered DATE NOT NULL,",
        "  status ENUM('active','inactive') NOT NULL DEFAULT 'active',",
        "  PRIMARY KEY (id), UNIQUE KEY uq_farmers_code (farmer_code),",
        "  CONSTRAINT fk_farmers_center FOREIGN KEY (collection_center_id)",
        "    REFERENCES collection_centers(id) ON DELETE SET NULL",
        ") ENGINE=InnoDB;",
        "",
        "CREATE TABLE tea_collections (",
        "  id INT UNSIGNED NOT NULL AUTO_INCREMENT,",
        "  farmer_id INT UNSIGNED NOT NULL,",
        "  collection_center_id INT UNSIGNED NULL,",
        "  collection_date DATE NOT NULL,",
        "  quantity_kg DECIMAL(10,2) NOT NULL,",
        "  rate_per_kg DECIMAL(10,2) NOT NULL,",
        "  gross_amount DECIMAL(12,2) NOT NULL,",
        "  quality_grade VARCHAR(2) NULL,",
        "  status ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',",
        "  PRIMARY KEY (id),",
        "  CONSTRAINT fk_collections_farmer FOREIGN KEY (farmer_id)",
        "    REFERENCES farmers(id) ON DELETE RESTRICT",
        ") ENGINE=InnoDB;",
        "",
        "CREATE TABLE payments (",
        "  id INT UNSIGNED NOT NULL AUTO_INCREMENT,",
        "  farmer_id INT UNSIGNED NOT NULL,",
        "  period_start DATE NOT NULL, period_end DATE NOT NULL,",
        "  total_kg DECIMAL(10,2) NOT NULL DEFAULT 0,",
        "  gross_amount DECIMAL(12,2) NOT NULL DEFAULT 0,",
        "  total_deductions DECIMAL(12,2) NOT NULL DEFAULT 0,",
        "  net_payable DECIMAL(12,2) NOT NULL DEFAULT 0,",
        "  amount_paid DECIMAL(12,2) NOT NULL,",
        "  balance DECIMAL(12,2) NOT NULL DEFAULT 0,",
        "  payment_date DATE NOT NULL,",
        "  method ENUM('cash','mpesa','bank','cheque') NOT NULL DEFAULT 'cash',",
        "  PRIMARY KEY (id)",
        ") ENGINE=InnoDB;",
    ])

    h2(doc, "Appendix B: Test Case Summary")
    add_table(doc, "Table B.1: Representative test cases and outcomes", [
        "No.", "Scenario", "Expected outcome", "Actual outcome", "Status"
    ], [
        ["1", "Valid admin login", "Dashboard opens", "Dashboard opened", "Passed"],
        ["2", "Invalid password", "Generic error", "Generic error shown", "Passed"],
        ["3", "Missing CSRF token", "403 page", "403 page returned", "Passed"],
        ["4", "Guest opens protected page", "Login redirect", "Redirected to login", "Passed"],
        ["5", "Clerk opens payments", "Access denied", "Redirected to dashboard", "Passed"],
        ["6", "Accountant opens collections", "Access denied", "Redirected to dashboard", "Passed"],
        ["7", "Create farmer", "Profile saved", "Profile opened", "Passed"],
        ["8", "Delete linked farmer", "Blocked", "Guard message shown", "Passed"],
        ["9", "Create collection 100 kg × 25", "Gross 2,500", "Gross 2,500.00", "Passed"],
        ["10", "Accept quality", "Status accepted", "Status updated", "Passed"],
        ["11", "Create deduction 200", "Deduction saved", "Deduction listed", "Passed"],
        ["12", "Pay 2,300", "Receipt paid in full", "Receipt shown", "Passed"],
        ["13", "Overpay by 100", "Rejected", "Rejection message", "Passed"],
        ["14", "Partial payment 500", "Balance remains", "Partial receipt", "Passed"],
        ["15", "Edit paid collection", "Blocked", "Redirected", "Passed"],
        ["16", "Delete payment", "Deduction released", "Deduction editable", "Passed"],
        ["17", "Daily report", "Report renders", "Report rendered", "Passed"],
        ["18", "CSV export", "text/csv", "CSV downloaded", "Passed"],
        ["19", "Self-deactivate admin", "Blocked", "Guard message", "Passed"],
        ["20", "Reset password and sign in", "New password works", "Login successful", "Passed"],
    ], widths=[1.0, 4.4, 3.8, 4.0, 2.0])

    h2(doc, "Appendix C: Installation and User Guide Summary")
    para(doc,
         "A detailed user manual is provided separately in `docs/User_Manual.docx` and "
         "`docs/User_Manual.pdf`. The quick installation steps are:")
    bullets(doc, [
        "Install XAMPP 8.2 or later and start Apache and MySQL.",
        "Copy the project folder to `C:\\xampp\\htdocs\\tea_collection`.",
        "Import `database/tea_collection_mysql.sql` through phpMyAdmin or the MySQL command line.",
        "Open `http://localhost/tea_collection/login.php`.",
        "Sign in with username `admin` and password `Admin@123`.",
        "Change the administrator password immediately from Settings → Change Password.",
        "Configure the cooperative name, logo, currency, default rate and receipt footer.",
        "Create user accounts for clerks and accountants, then register centres and farmers.",
    ], numbered=True)
    para(doc,
         "For Vercel, connect the GitHub repository, set the database environment variables, deploy with the "
         "`vercel-php` runtime, and import the PostgreSQL schema into Supabase or another PostgreSQL host. See "
         "the README for the full deployment checklist.")

    h2(doc, "Appendix D: Source Code Structure")
    _code(doc, [
        "tea_collection/",
        "  api/index.php            Vercel front controller/router",
        "  auth/                    login and logout",
        "  centers/                 collection centre CRUD",
        "  collections/             daily collection CRUD",
        "  config/                  config, database, auth",
        "  database/                MySQL and PostgreSQL schemas",
        "  deductions/              deduction CRUD and application",
        "  farmers/                 farmer CRUD and profile",
        "  includes/                header, sidebar, footer, functions",
        "  logs/                    activity log viewer",
        "  payments/                payment, receipt and delete",
        "  quality/                 inspection and grading",
        "  reports/                 data builder, HTML, CSV, print",
        "  settings/                system settings and password",
        "  users/                   user management",
        "  docs/                    documentation and screenshots",
        "  assets/                  CSS, JavaScript, images",
        "  dashboard.php            role-aware dashboard",
        "  login.php                public sign-in entry",
        "  vercel.json              Vercel routes and runtime",
    ])
