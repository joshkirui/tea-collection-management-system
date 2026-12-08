"""Build the academic project documentation (DOCX)."""
from pathlib import Path

from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.shared import Cm, Pt

from docx_helpers import (
    add_table, add_toc, base_document, bullets, figure, front_heading, h1, h2, h3,
    new_section, page_break, para,
)

ROOT = Path(__file__).resolve().parent
IMG = ROOT / "images"


def cover(doc):
    for _ in range(2):
        doc.add_paragraph()
    p = doc.add_paragraph("TEA COLLECTION MANAGEMENT SYSTEM FOR TEA FARMERS AND COLLECTION CENTERS", style="CoverTitle")
    p.paragraph_format.space_before = Pt(24)
    doc.add_paragraph("JOSHUA KIPKOECH", style="CoverMeta")
    doc.add_paragraph("REG. NO. DBIT/N/4752/09/25", style="CoverMeta")
    for _ in range(2):
        doc.add_paragraph()
    doc.add_paragraph(
        "A Research Project Submitted to the School of Science, Engineering and Technology in "
        "Partial Fulfilment of the Requirements for the Award of Diploma in Business Information "
        "Technology, Kabarak University.",
        style="CoverText",
    )
    for _ in range(3):
        doc.add_paragraph()
    doc.add_paragraph("NOVEMBER, 2026", style="CoverMeta")


def front_matter(doc):
    new_section(doc, fmt="lowerRoman", start=1, numbered=True)

    p = doc.add_paragraph("COPYRIGHT", style="FrontHeading")
    p.paragraph_format.page_break_before = False
    para(doc, "© 2026 Joshua Kipkoech. All rights reserved.")
    para(doc,
         "No part of this project may be reproduced, stored in any retrieval system or transmitted in any "
         "form or by any means, electronic, mechanical, photocopying or recording, without prior written "
         "permission of the author or Kabarak University on that behalf.")
    para(doc, "Sign: ________________________     Date: ________________________")

    front_heading(doc, "Declaration and Approval")
    para(doc,
         "I declare that this work has never been presented before to the School of Science, Engineering "
         "and Technology or to any other institution. No part of this research project shall be duplicated "
         "without prior consent of the author or Kabarak University.")
    para(doc, "Sign: ________________________     Date: ________________________")
    para(doc, "Student: Joshua Kipkoech")
    para(doc, "Reg. No: DBIT/N/4752/09/25")
    para(doc, "")
    para(doc, "This project has been submitted for examination with my approval as the university supervisor.")
    para(doc, "Sign: ________________________     Date: ________________________")
    para(doc, "Mr. Victor")
    para(doc, "Department of Science and Engineering, Kabarak University.")

    front_heading(doc, "Recommendation")
    para(doc,
         "This research project entitled “Tea Collection Management System for Tea Farmers and Collection "
         "Centers”, written by Joshua Kipkoech (DBIT/N/4752/09/25), is presented to the School of Science, "
         "Engineering and Technology of Kabarak University. I have reviewed this project and recommend that "
         "it be accepted in partial fulfilment of the requirements for the Diploma in Business Information "
         "Technology.")
    para(doc, "Signature: ________________________     Date: ________________________")
    para(doc, "Mr. Victor")
    para(doc, "Department of Science and Engineering")
    para(doc, "Kabarak University")

    front_heading(doc, "Acknowledgement")
    para(doc,
         "I am grateful to my supervisor, Mr. Victor, for his guidance, patience and valuable feedback "
         "throughout the design and development of this project. I thank the lecturers and staff of the School "
         "of Science, Engineering and Technology at Kabarak University for the knowledge and support they "
         "provided during my diploma programme.")
    para(doc,
         "I also appreciate the tea farmers, collection centre clerks and cooperative accountants who shared "
         "their experiences of record keeping, quality inspection and payment processing. Their explanations "
         "helped me understand the practical problems that this system addresses. Finally, I thank my family "
         "and friends for their encouragement, and God for the strength to complete this work.")

    front_heading(doc, "Dedication")
    para(doc,
         "This project is dedicated to my family, whose love, patience and belief in me carried me through "
         "every stage of this work. To my friends and classmates, thank you for the encouragement, the "
         "discussions and the constant reminder that every difficult problem can be solved one step at a time.")

    front_heading(doc, "Abstract")
    para(doc,
         "Tea collection is a data-intensive activity that links smallholder farmers to collection centres and, "
         "eventually, to processors and payment systems. Many collection centres still rely on paper registers, "
         "spreadsheets and manual calculations, which expose them to lost records, duplicate entries, arithmetic "
         "errors, delayed payments and limited accountability. This project designed and developed a Tea "
         "Collection Management System (TCMS) for tea farmers and collection centres. The system was developed "
         "using PHP 8, PDO, MySQL/MariaDB, Bootstrap 5 and Chart.js, with a PostgreSQL/Supabase deployment "
         "option. The specific objectives were to provide secure farmer and collection centre records, capture "
         "daily green-leaf deliveries and quality inspections, automate deductions and farmer payments, generate "
         "management reports, and enforce role-based access with an audit trail. The system was analysed and "
         "designed using a descriptive and iterative software development approach. Requirements were gathered "
         "through interviews, observation and document review, and the implementation was verified through more "
         "than one hundred automated HTTP assertions covering authentication, access control, CRUD operations, "
         "payment calculations, overpayment prevention, reports and CSV exports. The results showed that the "
         "system records deliveries accurately, computes gross values from quantity and rate, applies deductions "
         "only once, prevents payments above the net payable amount, and produces printable receipts and "
         "reports. The main recommendation is that cooperatives should deploy the system at collection centres, "
         "train clerks and accountants, protect the database with regular backups, and use the activity log for "
         "supervision. Further work may integrate mobile money callbacks, SMS notifications and offline-first "
         "collection capture.")
    doc.add_paragraph()
    p = doc.add_paragraph()
    r = p.add_run("Keywords: ")
    r.bold = True
    p.add_run("tea collection, smallholder farmers, management information system, quality inspection, "
              "deductions, payments, role-based access, PHP, MySQL, reports.")

    front_heading(doc, "Table of Contents")
    add_toc(doc)

    front_heading(doc, "List of Tables")
    add_toc(doc, instruction='TOC \\h \\z \\t "TableCaption,1"',
            placeholder="Right-click and update this field to list the tables.")

    front_heading(doc, "List of Figures")
    add_toc(doc, instruction='TOC \\h \\z \\t "FigureCaption,1"',
            placeholder="Right-click and update this field to list the figures.")

    front_heading(doc, "List of Abbreviations")
    abbreviations = [
        ("API", "Application Programming Interface"),
        ("CSV", "Comma-Separated Values"),
        ("CSRF", "Cross-Site Request Forgery"),
        ("DBMS", "Database Management System"),
        ("DOI", "Diffusion of Innovations"),
        ("ER", "Entity Relationship"),
        ("FAO", "Food and Agriculture Organization"),
        ("ICT", "Information and Communication Technology"),
        ("KDA", "Kenya Dairy Authority"),
        ("KES", "Kenyan Shilling"),
        ("KTDA", "Kenya Tea Development Agency"),
        ("M-Pesa", "Mobile money transfer service (Safaricom)"),
        ("PDO", "PHP Data Objects"),
        ("RBAC", "Role-Based Access Control"),
        ("RBV", "Resource-Based View"),
        ("SMS", "Short Message Service"),
        ("SQL", "Structured Query Language"),
        ("TAM", "Technology Acceptance Model"),
        ("TCMS", "Tea Collection Management System"),
        ("TOE", "Technology–Organisation–Environment"),
        ("UI", "User Interface"),
        ("UML", "Unified Modeling Language"),
        ("XAMPP", "Cross-platform Apache, MariaDB, PHP and Perl"),
    ]
    for short, full in abbreviations:
        p = doc.add_paragraph(style="BulletText")
        p.paragraph_format.line_spacing = 1.15
        r = p.add_run(short)
        r.bold = True
        p.add_run(" – " + full)


def chapter_one(doc):
    p = h1(doc, "Chapter One: Introduction")
    p.paragraph_format.page_break_before = False

    h2(doc, "1.1 Introduction")
    para(doc,
         "This chapter introduces the project by describing the background of tea collection management, the "
         "problem that motivated the study, the purpose and objectives of the system, and the scope and "
         "limitations of the work. It establishes why a dedicated information system is needed in a tea "
         "collection environment and how the proposed system responds to the operational needs of farmers, "
         "collection centre clerks, accountants and cooperative administrators.", first_indent=True)

    h2(doc, "1.2 Background to the Study")
    h3(doc, "1.2.1 The Tea Sector in Kenya")
    para(doc,
         "Tea is one of Kenya's most important agricultural exports and a major source of rural employment. "
         "Smallholder farmers deliver green leaf to collection centres that are managed by cooperatives or "
         "processing factories. The Kenya Tea Development Agency (KTDA) and independent factories operate "
         "networks of buying centres where leaf is weighed, recorded and transported for processing. The Tea "
         "Board of Kenya regulates the sector and provides guidance on quality and marketing. Because the crop "
         "is harvested throughout the year, collection centres handle a high volume of small, frequent "
         "transactions involving many farmers.")
    para(doc,
         "The value chain depends on accurate records. A farmer's delivery history determines the quantity of "
         "leaf attributed to that farmer, the quality grade assigned at inspection, and the deductions that may "
         "be applied before payment. When these records are incomplete or inconsistent, the farmer may be "
         "underpaid, the factory may receive leaf with an unclear origin, and the cooperative may be unable to "
         "reconcile its stock. Information systems therefore play a central role in improving transparency and "
         "operational efficiency in the tea sector.")

    h3(doc, "1.2.2 Tea Collection and Payment Operations")
    para(doc,
         "A typical collection centre receives green leaf from registered farmers, weighs it, records the date "
         "and time, assigns a preliminary quality grade, and forwards the leaf to a factory. The clerk may also "
         "record deductions for transport, fertilizer advances, input loans or other cooperative services. At "
         "the end of a payment period, the accountant totals the accepted deliveries, subtracts the deductions "
         "that apply to that period, and pays the farmer through cash, mobile money, a bank transfer or a "
         "cheque. A receipt or statement is then issued.")
    para(doc,
         "Each step generates data that must be linked. A delivery belongs to a farmer and a centre; a quality "
         "inspection belongs to a delivery; a deduction belongs to a farmer and may be applied to a payment; "
         "and a payment belongs to a farmer and covers a defined period. Manual registers and spreadsheets "
         "struggle to maintain these links consistently, especially when several clerks record deliveries at "
         "different centres.")

    h3(doc, "1.2.3 Challenges of Manual Collection Management")
    para(doc,
         "The current practices observed in many collection centres have several weaknesses. Paper registers "
         "are vulnerable to loss, damage and illegible handwriting. Duplicate entries may be created when a "
         "delivery is recorded twice or when a farmer is registered at more than one centre. Calculations of "
         "gross value, deductions and balances are performed manually or in unstructured spreadsheets, which "
         "increases the risk of arithmetic errors. Reports are prepared by copying figures from different "
         "sources, and the resulting totals may not reconcile.")
    para(doc,
         "There are also accountability gaps. Without an audit trail, it is difficult to establish who "
         "recorded a collection, changed a rate, applied a deduction or approved a payment. Farmers may wait "
         "for long periods without a clear statement of their deliveries and deductions. Supervisors lack "
         "timely information on daily intake, outstanding balances and centre performance. These problems "
         "motivate the development of an integrated system that captures data once and uses it consistently "
         "across operations, payments and reports.")

    h3(doc, "1.2.4 Digital Transformation in Agriculture")
    para(doc,
         "Digital tools are increasingly used in agriculture to improve traceability, financial inclusion and "
         "service delivery. Mobile money has made it easier to pay farmers, while web-based systems allow "
         "cooperatives to maintain central records that can be accessed from different locations. However, "
         "adoption depends on usability, affordability, connectivity and trust. A system designed for a "
         "collection centre should therefore be simple enough for clerks with basic computer skills, secure "
         "enough to protect farmer data, and flexible enough to run on a local server or a cloud platform.")
    para(doc,
         "The proposed Tea Collection Management System responds to this context. It is a web application "
         "that runs on XAMPP for local installations and can be deployed to Vercel with a PostgreSQL or "
         "Supabase database. It uses a green and white interface that reflects the tea theme, and it separates "
         "the work of administrators, clerks and accountants through role-based access control.")

    h2(doc, "1.3 Statement of the Problem")
    para(doc,
         "Tea collection centres handle frequent deliveries from many smallholder farmers, but many still rely "
         "on paper registers and manual calculations. This leads to inaccurate delivery records, duplicated "
         "entries, slow payment processing, unexplained deductions, weak accountability and difficulty in "
         "producing reliable reports. Farmers may not receive timely statements, while managers may not know "
         "the true daily intake or the outstanding balances owed to farmers. Existing spreadsheets address "
         "only part of the problem because they do not enforce relationships between farmers, collections, "
         "quality inspections, deductions and payments.")
    para(doc,
         "There is therefore a need for an integrated, secure and easy-to-use system that records tea "
         "collections, links quality and payment data, prevents overpayment, and provides accurate reports and "
         "audit information for collection centres.")

    h2(doc, "1.4 Purpose of the Study")
    para(doc,
         "The purpose of this project was to design and develop a web-based Tea Collection Management System "
         "that improves the accuracy, efficiency, transparency and accountability of tea collection operations "
         "for tea farmers and collection centres.")

    h2(doc, "1.5 Objectives of the Study")
    h3(doc, "1.5.1 General Objective")
    para(doc,
         "To develop a Tea Collection Management System that automates farmer registration, daily collection "
         "records, quality inspection, deductions, payments and reporting for tea collection centres.")

    h3(doc, "1.5.2 Specific Objectives")
    bullets(doc, [
        "To provide secure registration and management of farmers and collection centres, including status control and linked-record protection.",
        "To capture daily green-leaf deliveries and automatically compute gross values from quantity and rate, while recording quality grades and inspection details.",
        "To manage deductions and farmer payments within defined periods, apply deductions only once, prevent overpayment and issue printable receipts.",
        "To generate daily, monthly, farmer, centre, outstanding-balance and deduction reports with charts, CSV export and print support.",
        "To enforce role-based access control and maintain an activity log for accountability, backed by CSRF protection, password hashing and prepared statements.",
    ], numbered=True)

    h2(doc, "1.6 Research Questions")
    bullets(doc, [
        "How can farmer and collection centre records be captured and maintained accurately in a web-based system?",
        "How can daily tea collections and quality inspections be recorded so that gross values and grades are consistent?",
        "How can deductions and payments be processed without duplication or overpayment, and how can receipts be issued?",
        "How can reports and exports provide timely information for managers, accountants and farmers?",
        "How can authentication, role-based access and audit logging protect the system and improve accountability?",
    ], numbered=True)

    h2(doc, "1.7 Justification of the Study")
    para(doc,
         "The system is justified by the operational and financial risks of manual record keeping. Accurate "
         "records protect farmers from underpayment and protect the cooperative from fraudulent or duplicate "
         "claims. Automated calculations reduce the time spent on payment preparation and make it easier to "
         "explain deductions. Reports give managers evidence for planning, while the audit trail supports "
         "supervision and dispute resolution.")
    para(doc,
         "The project also has academic and practical value. It demonstrates how web technologies, relational "
         "databases and security controls can be combined to solve a real agricultural problem. It provides a "
         "foundation that a cooperative can extend with mobile money integration, SMS notifications and "
         "offline collection capture. Because the system supports both MySQL/MariaDB and PostgreSQL/Supabase, "
         "it can be deployed locally or in the cloud without a complete rewrite.")

    h2(doc, "1.8 Scope of the Study")
    para(doc,
         "The system covers the core activities of a tea collection centre: user authentication; management of "
         "farmers and collection centres; recording, editing and viewing daily collections; quality inspection "
         "and grading; deductions; farmer payments and receipts; reports and CSV exports; user administration; "
         "activity logs; and system settings such as the cooperative name, logo, currency and default rate per "
         "kilogram.")
    para(doc,
         "The system does not include leaf weighing hardware integration, tea processing factory operations, "
         "payroll, general ledger accounting, mobile money API callbacks or SMS gateways. It records the "
         "payment method and reference supplied by the accountant but does not initiate the actual financial "
         "transfer. These boundaries keep the project focused on collection management while leaving clear "
         "extension points for future work.")

    h2(doc, "1.9 Limitations of the Study")
    para(doc,
         "The project was developed and tested in a local XAMPP environment. The tests used representative "
         "data and automated HTTP requests rather than a full production deployment with live farmer accounts. "
         "Network conditions, existing cooperative hardware and staff digital literacy may affect performance "
         "in a real centre. The system depends on internet access when deployed to the cloud, although the "
         "local XAMPP option can operate on a local network.")
    para(doc,
         "The study also relied on interviews and observation from a limited number of participants. Their "
         "views may not represent every tea-growing region. Finally, the payment module records payments but "
         "does not integrate directly with M-Pesa or bank systems, so reconciliation of the actual transfer "
         "remains a manual control.")

    h2(doc, "1.10 Definition of Terms")
    definitions = [
        ("Tea collection", "The delivery of green tea leaf by a farmer to a collection centre, recorded with date, quantity, rate and quality information."),
        ("Collection centre", "A buying point where farmers deliver green leaf and clerks record deliveries before transport to a factory."),
        ("Quality grade", "A classification such as A, B or C assigned after inspecting the leaf for freshness, moisture and plucking standard."),
        ("Deduction", "An amount withheld from a farmer's gross payment for transport, fertilizer, input loans or other cooperative services."),
        ("Net payable", "The gross value of accepted deliveries in a period minus applicable deductions and payments already made for that period."),
        ("Overpayment", "A payment whose amount exceeds the remaining net payable balance for a farmer's period."),
        ("Role-based access control", "A security approach in which permissions are assigned to roles such as administrator, clerk and accountant."),
        ("CSRF token", "A random value embedded in forms and verified on submission to prevent cross-site request forgery attacks."),
        ("Activity log", "An audit record of actions performed in the system, including the user, module, details, IP address and time."),
        ("PDO", "PHP Data Objects, a database access layer that supports prepared statements and multiple database drivers."),
    ]
    for term, meaning in definitions:
        p = doc.add_paragraph(style="BulletText")
        p.paragraph_format.line_spacing = 1.15
        r = p.add_run(term + ": ")
        r.bold = True
        p.add_run(meaning)

    h2(doc, "1.11 Chapter Summary")
    para(doc,
         "This chapter introduced the tea collection context, described the weaknesses of manual records and "
         "stated the problem, purpose, objectives, research questions, justification, scope and limitations of "
         "the project. The next chapter reviews the theoretical and empirical literature that informed the "
         "design of the system.")


def chapter_two(doc):
    h1(doc, "Chapter Two: Literature Review")

    h2(doc, "2.1 Introduction")
    para(doc,
         "This chapter reviews literature on information systems, agricultural value chains, record keeping, "
         "payment processing and security. It begins with the theories that explain technology adoption and "
         "organisational capability, then examines tea collection operations and existing digital solutions. "
         "The chapter ends with a conceptual framework and a statement of the research gap addressed by the "
         "project.")

    h2(doc, "2.2 Theoretical Framework")
    h3(doc, "2.2.1 Technology Acceptance Model")
    para(doc,
         "The Technology Acceptance Model (TAM) explains that users adopt a technology when they perceive it as "
         "useful and easy to use (Davis, 1989). In a collection centre, perceived usefulness includes faster "
         "recording, accurate payments and reliable reports. Perceived ease of use includes simple forms, clear "
         "labels, automatic calculations and minimal typing. TAM informed the interface design: the system uses "
         "a familiar dashboard, role-specific menus, large forms and immediate feedback after every action.")
    para(doc,
         "TAM also highlights the importance of training and support. Even a well-designed system will not be "
         "adopted if clerks fear that it will replace them or if they cannot recover from mistakes. The user "
         "manual, validation messages and audit trail therefore form part of the adoption strategy.")

    h3(doc, "2.2.2 Diffusion of Innovations Theory")
    para(doc,
         "Rogers (2003) describes adoption as a process influenced by relative advantage, compatibility, "
         "complexity, trialability and observability. The proposed system offers relative advantage through "
         "automated calculations and printable receipts. It is compatible with existing collection workflows "
         "because it follows the sequence of registration, delivery, inspection, deduction and payment. It can "
         "be tried on a local XAMPP installation before cloud deployment, and its benefits are observable in "
         "daily reports and farmer statements.")
    para(doc,
         "The theory also suggests that adoption should be gradual. A cooperative can start with one centre, "
         "train a small group of clerks, and expand after the records and reports have been validated.")

    h3(doc, "2.2.3 Resource-Based View")
    para(doc,
         "The Resource-Based View argues that organisations gain sustained advantage from resources that are "
         "valuable, rare, difficult to imitate and well organised (Barney, 1991). Accurate farmer records, "
         "delivery history and payment data are valuable cooperative resources. When these records are "
         "digitised, they become easier to analyse and use for planning, credit assessment and quality "
         "improvement. The system converts scattered paper records into an organised information resource.")

    h3(doc, "2.2.4 Technology–Organisation–Environment Framework")
    para(doc,
         "The Technology–Organisation–Environment (TOE) framework explains adoption through technological "
         "context, organisational context and environmental context (Tornatzky & Fleischer, 1990). "
         "Technological context includes cost, compatibility and complexity. Organisational context includes "
         "management support, staff skills and processes. Environmental context includes regulation, market "
         "expectations and infrastructure. The project addresses these contexts by using low-cost open-source "
         "technologies, providing role-based workflows, and supporting both local and cloud deployment.")

    h2(doc, "2.3 Tea Production and Collection Management")
    para(doc,
         "Tea is a perennial crop that requires frequent harvesting. Smallholder farmers usually deliver leaf "
         "several times a week, and collection centres must process many transactions in a short period. "
         "Accuracy at the point of collection is critical because the weight and grade recorded there affect "
         "the farmer's income and the factory's intake. Studies of agricultural value chains emphasise that "
         "timely, reliable records improve coordination and reduce disputes between producers and buyers.")
    para(doc,
         "Collection centres also act as service points. Farmers may receive inputs on credit, use transport "
         "services or repay loans through deductions. A system that records only weight misses these financial "
         "relationships. The proposed system therefore treats the collection centre as part of an integrated "
         "record-keeping process that includes farmers, deliveries, quality, deductions and payments.")

    h2(doc, "2.4 Record Keeping and Farmer Payment Systems")
    para(doc,
         "Record keeping in small agricultural organisations often begins with paper registers and later moves "
         "to spreadsheets. Spreadsheets are useful for simple lists and calculations, but they lack enforced "
         "relationships, access control and audit trails. A single accidental formula change can alter many "
         "payments, and multiple copies of a workbook can diverge. Relational databases address these problems "
         "by enforcing keys, constraints and transactions (Elmasri & Navathe, 2016).")
    para(doc,
         "Payment systems in agriculture must handle periods, deductions and partial payments. A farmer may be "
         "paid monthly, but deductions can be recorded at different times. If a deduction is applied more than "
         "once, the farmer loses income; if a payment exceeds the net payable amount, the cooperative may "
         "struggle to recover the excess. The system therefore links each deduction to at most one payment and "
         "recomputes the remaining balance on the server before saving a payment.")

    h2(doc, "2.5 Quality Assurance and Traceability")
    para(doc,
         "Quality inspection protects both the farmer and the factory. Fresh leaf, an acceptable moisture level "
         "and a good plucking standard produce better tea. A grade recorded at collection helps the factory "
         "plan processing and provides feedback to farmers. Traceability requires that each delivery can be "
         "linked to a farmer, a centre, a date and an inspection result.")
    para(doc,
         "The system stores quality information in a separate table linked one-to-one with a collection. This "
         "design allows the collection record to remain stable while inspection details are added or updated. "
         "The quality module updates both the inspection record and the collection status so that reports and "
         "payment calculations use the same accepted/rejected decision.")

    h2(doc, "2.6 Existing Digital Solutions and Their Limitations")
    para(doc,
         "Existing solutions include spreadsheets, mobile money statements, standalone weighing systems and "
         "large enterprise resource planning (ERP) platforms. Spreadsheets are affordable but weak on "
         "integrity and access control. Mobile money statements show payments but not the deliveries and "
         "deductions that produced them. Weighing systems may capture weight but not farmer registration, "
         "quality or reporting. ERP platforms offer comprehensive features but can be expensive and complex "
         "for a small cooperative.")
    para(doc,
         "The proposed system occupies a middle ground. It is small enough to be understood and maintained by "
         "a diploma-level developer, yet it includes the core controls needed for reliable collection "
         "management: authentication, role-based access, linked records, automated calculations, receipts, "
         "reports and an audit trail.")

    h2(doc, "2.7 Security, Privacy and Role-Based Access Control")
    para(doc,
         "Agricultural records contain personal and financial information, including names, phone numbers, "
         "national identification numbers and payment history. The Kenya Data Protection Act (2019) requires "
         "organisations to protect personal data and use it only for legitimate purposes. Security is therefore "
         "not an optional feature; it is part of the system's responsibility to farmers.")
    para(doc,
         "The OWASP Top 10 identifies injection, broken access control, insecure design, security "
         "misconfiguration and authentication failures as major risks (OWASP Foundation, 2023). The system "
         "mitigates these risks through PDO prepared statements, output escaping, CSRF tokens on all POST "
         "requests, password hashing with `password_hash()`, session controls and role checks on every "
         "restricted page. An activity log records significant actions for accountability.")

    h2(doc, "2.8 Conceptual Framework")
    para(doc,
         "The conceptual framework in Figure 2.1 shows how the system's functions are expected to improve tea "
         "collection management. The independent variables are the core modules: farmer and centre "
         "registration, daily collection capture, quality inspection, deductions and payments, and reports and "
         "audit. These are mediated by the system itself, which enforces validation, calculations and access "
         "control. The dependent variable is efficient and accountable tea collection management, observed "
         "through accuracy, speed, transparency, record integrity and timely reporting. User roles, training, "
         "ICT infrastructure and data security moderate the relationship.")
    figure(doc, IMG / "conceptual_framework.png", "Figure 2.1: Conceptual framework of the study",
           width=6.3, source_is_screenshot=False)

    h2(doc, "2.9 Research Gap")
    para(doc,
         "The literature describes the benefits of digital records and the risks of manual systems, but many "
         "small collection centres still lack an affordable, integrated tool that covers the full workflow. "
         "Generic spreadsheets do not enforce relationships or prevent overpayment. Large ERP systems are often "
         "beyond the budget and skills of a small cooperative. There is a gap for a focused web application "
         "that combines farmer registration, delivery capture, quality inspection, deductions, payments, "
         "receipts, reports and audit logging in one secure package.")
    para(doc,
         "This project addresses that gap by developing a system that is simple to deploy on XAMPP, portable "
         "to a cloud database, and designed around the actual sequence of tea collection activities.")

    h2(doc, "2.10 Chapter Summary")
    para(doc,
         "This chapter reviewed TAM, diffusion of innovations, the resource-based view and the TOE framework, "
         "and examined literature on tea collection, record keeping, payments, quality and security. It "
         "presented the conceptual framework and identified the gap for an integrated, affordable collection "
         "management system. The next chapter describes the methodology used to analyse, design and test the "
         "system.")
