"""Build the end-user manual (DOCX).

Run:  python docs/build_user_manual.py
Output: docs/User_Manual.docx
"""
from pathlib import Path

from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.shared import Pt

from docx_helpers import (
    add_table, add_toc, base_document, bullets, figure, h1, h2, h3,
    new_section, para,
)

ROOT = Path(__file__).resolve().parent
IMG = ROOT / "images"
OUT = ROOT / "User_Manual.docx"


def cover(doc):
    for _ in range(3):
        doc.add_paragraph()
    p = doc.add_paragraph("TEA COLLECTION MANAGEMENT SYSTEM", style="CoverTitle")
    p.paragraph_format.space_before = Pt(24)
    doc.add_paragraph("USER MANUAL", style="CoverTitle")
    for _ in range(2):
        doc.add_paragraph()
    doc.add_paragraph(
        "A step-by-step guide for administrators, collection centre clerks and accountants",
        style="CoverText",
    )
    for _ in range(4):
        doc.add_paragraph()
    doc.add_paragraph("Version 1.0", style="CoverMeta")
    doc.add_paragraph("November 2026", style="CoverMeta")
    doc.add_paragraph()
    doc.add_paragraph(
        "Tea Collection Management System for Tea Farmers and Collection Centers",
        style="CoverText",
    )


def front(doc):
    new_section(doc, fmt="lowerRoman", start=1, numbered=True)

    p = doc.add_paragraph("ABOUT THIS MANUAL", style="FrontHeading")
    p.paragraph_format.page_break_before = False
    para(doc,
         "This manual explains how to install, sign in to and use the Tea Collection Management "
         "System (TCMS). It is written for three groups of users: administrators, who configure "
         "the system and manage accounts; collection centre clerks, who register farmers, record "
         "daily deliveries and capture quality inspections; and accountants, who record deductions, "
         "process payments and prepare reports.")
    para(doc,
         "Each chapter follows the same pattern: it explains what the task is for, lists the steps "
         "in order, and shows the screen you should expect to see. Words in bold refer to buttons, "
         "menu items or field labels on the screen. Where a value must be typed exactly, it is shown "
         "in a monospaced font, for example `Admin@123`.")
    para(doc,
         "The screenshots in this manual were captured from a demonstration database. The farmer "
         "names, phone numbers and payment amounts are fictitious and are included only to show how "
         "the screens behave. Your own data will differ.")

    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(12)
    p.paragraph_format.space_after = Pt(6)
    p.add_run("Conventions used in this manual").bold = True
    add_table(doc, "Table 1: Conventions", ["Convention", "Meaning"], [
        ["**Bold text**", "A button, menu item, tab or field label on the screen."],
        ["`Monospaced text`", "A value to type, a file name, a folder path or a URL."],
        ["→", "A sequence of menu choices, for example Farmers → Add farmer."],
        ["Note", "Information that helps you avoid a common mistake."],
        ["Warning", "An action that cannot easily be undone."],
    ], widths=[4.0, 11.2], rich=False)

    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(12)
    p.paragraph_format.space_after = Pt(6)
    p.add_run("Before you begin").bold = True
    para(doc,
         "You need a computer with a modern browser (Chrome, Edge or Firefox), the address of the "
         "system, and a username and password issued by your administrator. If you are installing "
         "the system yourself, see Chapter 2.")

    p = doc.add_paragraph("TABLE OF CONTENTS", style="FrontHeading")
    add_toc(doc, placeholder="Right-click and update the field to build the table of contents.")


def chapter_one(doc):
    para(doc,
         "The Tea Collection Management System replaces paper registers and spreadsheets with a "
         "single web application. It records each farmer, each delivery, each quality inspection, "
         "each deduction and each payment, and it produces the reports that managers and "
         "accountants need.")
    para(doc,
         "The system has three roles. The table below summarises what each role can do. If a menu "
         "item described in this manual is missing, your account does not have that permission; ask "
         "your administrator.")

    add_table(doc, "Table 2: What each role can do", ["Area", "Administrator", "Clerk", "Accountant"], [
        ["Dashboard", "Full overview", "Operational overview", "Financial overview"],
        ["Farmers and centres", "View, add, edit, deactivate, delete", "View, add, edit", "View only"],
        ["Collections and quality", "View, add, edit, delete", "View, add, edit", "View only"],
        ["Deductions and payments", "Full access", "No access", "Full access"],
        ["Reports and CSV", "All reports", "Operational reports", "All reports"],
        ["Users and settings", "Full access", "No access", "No access"],
        ["Activity logs", "View and filter", "No access", "No access"],
    ], widths=[4.0, 4.4, 3.4, 3.4])

    para(doc,
         "The most common daily sequence is: a clerk records a delivery, a second clerk or "
         "supervisor accepts the quality, the accountant records any deductions, and at the end of "
         "the period the accountant prepares a payment and prints a receipt. Reports can be viewed "
         "at any point.")


def chapter_two(doc):
    h1(doc, "2. Installing and starting the system")
    h3(doc, "2.1 Local installation with XAMPP")
    bullets(doc, [
        "Install XAMPP 8.2 or later. Start **Apache** and **MySQL** from the XAMPP Control Panel.",
        "Copy the project folder so that it becomes `C:\\xampp\\htdocs\\tea_collection`.",
        "Open `http://localhost/phpmyadmin` in your browser.",
        "Choose **Import**, select `database/tea_collection_mysql.sql` from the project folder and click **Go**.",
        "Wait for the success message. The database `tea_collection_db` is created and seeded.",
        "Open `http://localhost/tea_collection/login.php`.",
    ], numbered=True)

    h3(doc, "2.2 First sign-in")
    para(doc,
         "The system is supplied with one administrator account. Use it only for the first "
         "sign-in, then change the password immediately.")
    add_table(doc, "Table 3: Default administrator account", ["Field", "Value"], [
        ["Username", "`admin`"],
        ["Password", "`Admin@123`"],
    ], widths=[4.0, 11.2])
    para(doc,
         "Warning: do not leave the default password in place on a live system. Anyone who knows it "
         "can manage users, change rates and delete records.")

    h3(doc, "2.3 Creating the first real users")
    bullets(doc, [
        "Sign in as the administrator.",
        "Open **Users → Add user**.",
        "Enter a username, full name, email address and phone number.",
        "Choose the role: **Clerk** for collection staff, **Accountant** for finance staff.",
        "Type a strong password and save. Give the password to the user in person and ask them to change it.",
    ], numbered=True)

    h3(doc, "2.4 Configuring the cooperative details")
    bullets(doc, [
        "Open **Settings**.",
        "Enter the system name, cooperative name, address, phone, email and receipt footer.",
        "Set the currency and the default rate per kilogram. New collections use this rate; existing collections keep the rate they were saved with.",
        "Upload a logo if required (PNG, JPG, GIF or WebP, up to 2 MB).",
        "Click **Save settings**.",
    ], numbered=True)
    figure(doc, IMG / "settings.jpeg", "Figure 1: The Settings page", width=5.5, max_height=859)


def chapter_three(doc):
    h1(doc, "3. Signing in and using the dashboard")
    h3(doc, "3.1 Signing in")
    bullets(doc, [
        "Open the system address, for example `http://localhost/tea_collection/login.php`.",
        "Type your username or email address.",
        "Type your password. Click the eye icon to show or hide it.",
        "Click **Sign in**.",
    ], numbered=True)
    para(doc,
         "If the details are correct you are taken to the dashboard. If not, a short message tells "
         "you that the credentials were not recognised. After five failed attempts in the same "
         "session the form is temporarily locked; wait a few minutes and try again.")
    para(doc,
         "Note: passwords are case-sensitive. Check that Caps Lock is off before trying again.")
    figure(doc, IMG / "login.jpeg", "Figure 2: The sign-in page", width=5.5, max_height=904)

    h3(doc, "3.2 Reading the dashboard")
    para(doc,
         "The dashboard is the first page after signing in. The four cards at the top show the "
         "figures that matter most for the day:")
    add_table(doc, "Table 4: Dashboard cards", ["Card", "What it shows"], [
        ["Active farmers", "Farmers whose status is active and who can deliver tea."],
        ["Today's intake", "Total kilograms recorded today across all centres."],
        ["Month to date", "Total kilograms and gross value for the current month."],
        ["Outstanding balance", "The amount still owed to farmers after deductions and payments."],
    ], widths=[4.5, 10.7])
    para(doc,
         "Below the cards, the seven-day intake chart shows the daily volume for the past week, "
         "and the monthly trend chart compares this month with previous months. The recent "
         "deliveries table lists the latest records with a link to each farmer.")
    figure(doc, IMG / "dashboard.jpeg", "Figure 3: The dashboard", width=5.8, max_height=1250)

    h3(doc, "3.3 Using the sidebar")
    para(doc,
         "The sidebar is grouped by purpose. **Overview** contains the dashboard. **Operations** "
         "contains farmers, collection centres, collections and quality. **Finance** contains "
         "deductions, payments and reports. **Administration** contains users, activity logs and "
         "settings, and is visible only to administrators.")
    para(doc,
         "The **+ New collection** button at the top of the dashboard is a shortcut to the "
         "collection form. The **Record payment**, **View report** and **All collections** buttons "
         "lead to the other frequent tasks.")

    h3(doc, "3.4 Signing out")
    para(doc,
         "Click your name in the top-right corner and choose **Sign out**. Always sign out on a "
         "shared computer so that the next person cannot use your session.")


def chapter_four(doc):
    h1(doc, "4. Clerk tasks: farmers, centres and collections")

    h3(doc, "4.1 Registering a collection centre")
    bullets(doc, [
        "Open **Collection centres → Add centre**.",
        "Enter a unique centre code, for example `C004`.",
        "Enter the centre name, location and the clerk in charge.",
        "Leave the status as **Active** and click **Save centre**.",
    ], numbered=True)
    para(doc,
         "A centre that already has farmers or collections cannot be deleted. Set it to **Inactive** "
         "instead so that it no longer appears when recording new deliveries but remains in "
         "historical reports.")

    h3(doc, "4.2 Registering a farmer")
    bullets(doc, [
        "Open **Farmers → Add farmer**.",
        "Enter a unique farmer code, full name, national ID and phone number.",
        "Choose the gender, type the village and select the collection centre.",
        "Set the registration date. The default is today.",
        "Click **Save farmer**. The farmer profile opens.",
    ], numbered=True)
    para(doc,
         "Tip: agree a code format with the cooperative before you start, for example `F001`, "
         "`F002`. Codes must be unique and should not be reused for a different person.")
    figure(doc, IMG / "farmers.jpeg", "Figure 4: The farmer register", width=5.8, max_height=1140)

    h3(doc, "4.3 Finding a farmer")
    para(doc,
         "The farmer register supports a text search and a centre filter. Type part of a name, "
         "code or phone number and press **Search**. Click a farmer's name to open the profile, "
         "which shows contact details, recent deliveries, quality results, deductions, payments and "
         "the outstanding balance.")

    h3(doc, "4.4 Recording a daily collection")
    bullets(doc, [
        "Open **Collections → New collection**.",
        "Select the farmer. Only active farmers are listed.",
        "Select the collection centre. It defaults to the farmer's centre.",
        "Confirm the collection date and time.",
        "Enter the quantity in kilograms.",
        "Check the rate per kilogram. It is pre-filled with the default rate and can be changed for this delivery.",
        "Select a provisional grade and add a remark if needed.",
        "Click **Save collection**. The gross amount is calculated as quantity × rate.",
    ], numbered=True)
    para(doc,
         "Note: the gross amount is computed by the system. You do not type it. If the total looks "
         "wrong, check the quantity and rate before saving.")
    figure(doc, IMG / "collections.jpeg", "Figure 5: Daily collection records", width=5.8, max_height=1250)

    h3(doc, "4.5 Filtering and reading the collection list")
    para(doc,
         "The collection list can be filtered by date, farmer, centre, status and free text. The "
         "bottom of the table shows the page totals for quantity and gross value, which is useful "
         "when checking a day's intake. Status badges mean the following:")
    add_table(doc, "Table 5: Collection statuses", ["Status", "Meaning"], [
        ["Pending", "Recorded but not yet inspected. It is not included in payment totals."],
        ["Accepted", "Inspected and approved. It counts towards the farmer's payable amount."],
        ["Rejected", "Inspected and not approved. It appears in records but is not paid."],
    ], widths=[3.5, 11.7])

    h3(doc, "4.6 Inspecting quality")
    bullets(doc, [
        "Open **Quality** or click the quality link on a collection row.",
        "Choose the inspection result: **Accepted** or **Rejected**.",
        "Assign the grade: **A**, **B** or **C**.",
        "Enter the moisture percentage if it was measured.",
        "Add leaf quality notes and, if applicable, a deduction reason.",
        "Confirm the inspection date and click **Save inspection**.",
    ], numbered=True)
    para(doc,
         "Saving the inspection updates both the quality record and the collection status. This "
         "means reports and payments always use the same decision. A collection that falls inside "
         "a period that has already been paid cannot be edited; contact the accountant if a "
         "correction is needed.")


def chapter_five(doc):
    h1(doc, "5. Accountant tasks: deductions, payments and receipts")

    h3(doc, "5.1 Recording a deduction")
    bullets(doc, [
        "Open **Deductions → Add deduction**.",
        "Select the farmer and the deduction date.",
        "Choose the type: **Transport**, **Fertilizer**, **Loan** or **Other**.",
        "Enter the amount and a clear description.",
        "Click **Save deduction**.",
    ], numbered=True)
    para(doc,
         "A deduction is included in the net payable for the period that contains its date. Once it "
         "has been applied to a payment it is locked: you cannot edit or delete it until the "
         "payment is removed. This protects the payment history.")

    h3(doc, "5.2 Preparing a payment")
    bullets(doc, [
        "Open **Payments → Record payment**.",
        "Select the farmer.",
        "Choose the period start and end dates, for example 1 to 30 November.",
        "Click **Preview**. The system loads the accepted deliveries, the deductions and any earlier payments for the period.",
        "Check the totals: kilograms, gross value, deductions, already paid and net payable.",
        "Enter the amount being paid, the payment date, the method and a reference.",
        "Click **Save payment**. The receipt opens.",
    ], numbered=True)
    para(doc,
         "The formula used by the system is: net payable = accepted gross for the period − "
         "deductions dated in the period − payments already recorded for the period. The amount "
         "you enter cannot exceed the remaining net payable. If you try to pay more, the system "
         "rejects the payment and explains why.")
    figure(doc, IMG / "payment_preview.jpeg", "Figure 6: Payment preview", width=5.8, max_height=928)
    figure(doc, IMG / "payments.jpeg", "Figure 7: The payments register", width=5.8, max_height=1016)

    h3(doc, "5.3 Understanding partial payments")
    para(doc,
         "If a farmer is paid part of the amount, the receipt is marked **PARTIAL PAYMENT** and the "
         "remaining balance stays on the record. When you open the preview again, the deductions are "
         "still shown for information, but the ones already applied are not subtracted twice. Pay "
         "the remaining balance in the same way; the final receipt is marked **PAID IN FULL**.")

    h3(doc, "5.4 Printing and filing a receipt")
    para(doc,
         "After saving a payment the receipt opens automatically. Click **Print receipt** to send it "
         "to the printer or save it as a PDF. The receipt shows the cooperative details, the farmer, "
         "the period, total kilograms, gross value, deductions, amount paid and remaining balance. "
         "File the printed copy according to the cooperative's procedure, or hand it to the farmer.")
    figure(doc, IMG / "receipt.jpeg", "Figure 8: A printable payment receipt", width=5.5, max_height=859)

    h3(doc, "5.5 Correcting a payment")
    para(doc,
         "Only an administrator can delete a payment. Deleting a payment releases the deductions "
         "that were applied to it, so they become editable again and can be applied to a new "
         "payment. Always record the reason for the correction in the cooperative's payment "
         "register. Paid collection periods remain locked even after the payment is deleted, which "
         "preserves the delivery history.")


def chapter_six(doc):
    h1(doc, "6. Reports and exports")
    para(doc,
         "Open **Reports** and choose a report from the tabs. Each report has filters at the top "
         "and three actions: **Apply** to refresh, **Export CSV** to download the data, and "
         "**Print** for a paper-friendly view.")

    add_table(doc, "Table 6: Available reports", ["Report", "Filters", "What it is used for"], [
        ["Daily collection", "Date, centre", "Checking a day's intake and the deliveries recorded."],
        ["Monthly collection", "Month, centre", "Monthly totals, farmer counts and trends."],
        ["Farmer statement", "Farmer, date range", "Explaining deliveries, deductions, payments and balance to a farmer."],
        ["Centre report", "Date range", "Comparing intake and value across centres."],
        ["Outstanding balances", "As at date", "Knowing what is still owed to each farmer."],
        ["Deductions", "Date range, type", "Reviewing deductions by type and farmer."],
    ], widths=[4.2, 4.0, 7.0])

    figure(doc, IMG / "report_monthly.jpeg", "Figure 9: The monthly collection report", width=5.8, max_height=1220)
    figure(doc, IMG / "report_farmer.jpeg", "Figure 10: A farmer statement", width=5.8, max_height=1250)

    h3(doc, "6.1 Exporting to CSV")
    para(doc,
         "Click **Export CSV** to download the current report. The file opens in Excel or any "
         "spreadsheet program. The export uses the same filters as the screen, so apply the filters "
         "first if you want a narrower file.")

    h3(doc, "6.2 Printing a report")
    para(doc,
         "Click **Print**. The browser print dialog opens with a clean layout that hides the sidebar, "
         "buttons and filters. Choose the printer, or choose **Save as PDF** to keep an electronic "
         "copy.")


def chapter_seven(doc):
    h1(doc, "7. Administrator tasks")

    h3(doc, "7.1 Managing users")
    para(doc,
         "Open **Users** to see all accounts. The list shows the username, full name, role and "
         "status. From here you can add a user, edit details, reset a password, activate or "
         "deactivate an account, and delete an account that is no longer needed.")
    bullets(doc, [
        "**Add user**: enter the details, choose the role and set a password.",
        "**Edit**: change the name, email, phone or role.",
        "**Reset password**: set a new temporary password and give it to the user.",
        "**Deactivate**: the user can no longer sign in but their history is kept.",
        "**Delete**: removes the account permanently. This is blocked if the account is your own or is the last active administrator.",
    ], numbered=True)
    figure(doc, IMG / "users.jpeg", "Figure 11: User management", width=5.5, max_height=859)

    h3(doc, "7.2 Reviewing the activity log")
    para(doc,
         "Open **Activity logs** to see who did what and when. Each entry records the user, action, "
         "module, details, IP address and time. Filter by text, module, action, user or date range. "
         "The log is read-only, which is what makes it useful as evidence during an audit or a "
         "dispute.")
    figure(doc, IMG / "logs.jpeg", "Figure 12: The activity log", width=5.8, max_height=1100)

    h3(doc, "7.3 Changing your own password")
    bullets(doc, [
        "Click your name in the top-right corner and choose **Change password**.",
        "Type your current password.",
        "Type the new password twice.",
        "Click **Update password**. You stay signed in.",
    ], numbered=True)
    para(doc,
         "Choose a password that is at least eight characters long and mixes letters, numbers and "
         "symbols. Do not reuse a password from another system.")

    h3(doc, "7.4 Backing up the database")
    para(doc,
         "On a local XAMPP installation, open phpMyAdmin, select `tea_collection_db`, choose "
         "**Export**, keep the SQL format and click **Go**. Store the downloaded file in a "
         "different location from the computer. For a cloud deployment, use the backup feature of "
         "your database provider. Test a restore at least once so that you know the backup is "
         "usable.")


def chapter_eight(doc):
    h1(doc, "8. Common questions and troubleshooting")

    add_table(doc, "Table 7: Troubleshooting", ["Problem", "Likely cause", "What to do"], [
        ["The login page does not open", "Apache or MySQL is stopped, or the folder name is wrong",
         "Start Apache and MySQL in XAMPP. Confirm the folder is `htdocs/tea_collection` and the address ends with `/tea_collection/login.php`."],
        ["The page says the database cannot be reached", "The database has not been imported or the credentials are wrong",
         "Import the SQL file. Check `DB_HOST`, `DB_NAME`, `DB_USER` and `DB_PASS` in `.env` or the Vercel environment variables."],
        ["A menu item is missing", "Your role does not have that permission",
         "Ask an administrator to review your role. Do not share another user's account."],
        ["Cannot delete a farmer or centre", "The record has linked collections, deductions or payments",
         "Set the record to **Inactive** instead. This keeps history intact."],
        ["Cannot edit a collection", "The delivery falls inside a period that has already been paid",
         "Contact the accountant. Paid periods are locked to protect the payment history."],
        ["A deduction cannot be edited", "It has been applied to a payment",
         "An administrator must delete the payment before the deduction can be changed."],
        ["The payment is rejected as too high", "The amount exceeds the remaining net payable",
         "Open the preview again and check the net payable. Pay the remaining balance or less."],
        ["The logo does not appear", "The upload failed or the file type is not allowed",
         "Use a PNG, JPG, GIF or WebP file under 2 MB. On Vercel, uploads may reset after a redeploy, so keep the original file."],
        ["The CSV opens with all text in one column", "The spreadsheet is using the wrong separator",
         "Use **Data → Text to Columns** and choose comma as the separator."],
        ["A record was saved twice", "The form was submitted twice",
         "Check the list for duplicates. Contact an administrator to remove the extra record; every deletion is logged."],
    ], widths=[3.8, 4.6, 6.8])

    h2(doc, "9. Glossary")
    terms = [
        ("Accepted", "A quality decision that allows a delivery to count towards payment."),
        ("Balance", "The amount still owed to a farmer for a period after deductions and payments."),
        ("Collection centre", "A buying point where farmers deliver green leaf."),
        ("CSV", "A plain text file of rows and columns that opens in a spreadsheet."),
        ("Deduction", "An amount withheld from a farmer's gross payment, for example transport or a loan."),
        ("Gross value", "Quantity in kilograms multiplied by the rate per kilogram."),
        ("Net payable", "Gross value minus deductions and payments already made for the period."),
        ("Partial payment", "A payment that is less than the remaining balance for a period."),
        ("Period", "The start and end dates covered by a payment, usually a month."),
        ("Receipt", "The printable document that confirms a payment."),
        ("Role", "The set of permissions given to a user: administrator, clerk or accountant."),
    ]
    for term, meaning in terms:
        p = doc.add_paragraph(style="BulletText")
        p.paragraph_format.line_spacing = 1.15
        r = p.add_run(term + ": ")
        r.bold = True
        p.add_run(meaning)

    h2(doc, "10. Getting help")
    para(doc,
         "If a problem is not covered here, note the page you were on, the action you took, the "
         "exact message shown and the time it happened. Send this information to your system "
         "administrator. Administrators can use the activity log to see what happened around that "
         "time, which usually makes the cause clear.")


def main():
    doc = base_document()
    cover(doc)
    front(doc)
    new_section(doc, fmt="decimal", start=1, numbered=True)

    p = doc.add_paragraph("1. INTRODUCTION", style="Heading 1")
    p.paragraph_format.page_break_before = False
    _body(doc)
    doc.save(OUT)
    print("written", OUT)


def _body(doc):
    # Chapter 1 heading was already added; chapter_one only adds level-2 content.
    chapter_one(doc)
    chapter_two(doc)
    chapter_three(doc)
    chapter_four(doc)
    chapter_five(doc)
    chapter_six(doc)
    chapter_seven(doc)
    chapter_eight(doc)


if __name__ == "__main__":
    main()
