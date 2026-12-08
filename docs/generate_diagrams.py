"""Generate the academic diagrams used in the project documentation."""
from pathlib import Path

import matplotlib
matplotlib.use("Agg")
import matplotlib.pyplot as plt
from matplotlib.patches import FancyBboxPatch, FancyArrowPatch, Ellipse

OUT = Path(__file__).resolve().parent / "images"
OUT.mkdir(parents=True, exist_ok=True)

GREEN_DARK = "#14532d"
GREEN = "#15803d"
GREEN_LIGHT = "#e8f6ec"
GREEN_MID = "#bbf7d0"
GREY = "#4b5563"
WHITE = "#ffffff"


def box(ax, x, y, w, h, text, fc=GREEN_LIGHT, ec=GREEN, size=10, weight="normal", radius=0.02):
    patch = FancyBboxPatch(
        (x, y), w, h,
        boxstyle=f"round,pad=0.012,rounding_size={radius}",
        linewidth=1.2, edgecolor=ec, facecolor=fc,
    )
    ax.add_patch(patch)
    ax.text(x + w / 2, y + h / 2, text, ha="center", va="center", fontsize=size,
            color="#111827", wrap=True, fontweight=weight)
    return patch


def arrow(ax, start, end, text="", color=GREEN, style="-|>", rad=0.0):
    a = FancyArrowPatch(start, end, arrowstyle=style, mutation_scale=14,
                        linewidth=1.4, color=color,
                        connectionstyle=f"arc3,rad={rad}")
    ax.add_patch(a)
    if text:
        ax.text((start[0] + end[0]) / 2, (start[1] + end[1]) / 2 + 0.015, text,
                ha="center", va="bottom", fontsize=8, color=GREY)


def canvas(width=10, height=6.4):
    fig, ax = plt.subplots(figsize=(width, height), dpi=200)
    ax.set_xlim(0, 1)
    ax.set_ylim(0, 1)
    ax.axis("off")
    fig.patch.set_facecolor(WHITE)
    return fig, ax


def save(fig, name):
    fig.savefig(OUT / name, bbox_inches="tight", facecolor=WHITE)
    plt.close(fig)
    print("created", name)


def conceptual_framework():
    fig, ax = canvas(11, 6.6)
    ax.text(0.5, 0.96, "System-Mediated Tea Collection Management", ha="center", fontsize=14,
            fontweight="bold", color=GREEN_DARK)

    ax.text(0.16, 0.86, "Independent Variables", ha="center", fontsize=10,
            fontweight="bold", color=GREEN_DARK)
    ivs = [
        "Farmer and centre registration",
        "Daily green-leaf capture",
        "Quality inspection and grading",
        "Deductions and payment processing",
        "Reports, audit trail and settings",
    ]
    y = 0.76
    for item in ivs:
        box(ax, 0.02, y, 0.28, 0.075, item, size=9)
        y -= 0.105

    box(ax, 0.36, 0.46, 0.27, 0.20,
        "Tea Collection\nManagement System\n\n(PHP, PDO, secure\nweb application)",
        fc="#dcfce7", ec=GREEN_DARK, size=10, weight="bold")
    box(ax, 0.69, 0.42, 0.29, 0.27,
        "Dependent Variable\n\nEfficient and accountable\ntea collection:\naccuracy, speed,\ntransparency and\nrecord integrity",
        fc="#f0fdf4", ec=GREEN_DARK, size=9.5, weight="bold")

    for yy in [0.795, 0.69, 0.585, 0.48, 0.375]:
        arrow(ax, (0.30, min(yy, 0.64)), (0.36, 0.56), rad=0.02)
    arrow(ax, (0.63, 0.56), (0.69, 0.56), "enables")

    box(ax, 0.18, 0.08, 0.64, 0.13,
        "Moderating context: user role and training  |  ICT infrastructure and connectivity  |  data security and policy compliance",
        fc="#f9fafb", ec=GREY, size=8.5)
    arrow(ax, (0.50, 0.21), (0.50, 0.42), color=GREY, style="<|-|>")
    save(fig, "conceptual_framework.png")


def system_architecture():
    fig, ax = canvas(11, 7.4)
    ax.text(0.5, 0.96, "Three-Tier Web Application Architecture", ha="center", fontsize=15,
            fontweight="bold", color=GREEN_DARK)

    layers = [
        (0.76, 0.15, 0.86, "Presentation Layer",
         "Responsive HTML5 pages  |  Bootstrap 5 green/white theme  |  Chart.js dashboards  |  printable receipts and reports"),
        (0.56, 0.14, 0.86, "Application Layer",
         "PHP 8 modules: authentication, farmers, collection centres, collections, quality, deductions, payments, reports, users, settings"),
        (0.36, 0.14, 0.86, "Data Access Layer",
         "PDO prepared statements  |  input validation  |  database transactions  |  role and CSRF guards"),
        (0.16, 0.14, 0.86, "Database Layer",
         "MySQL / MariaDB (local XAMPP)  |  PostgreSQL / Supabase (cloud deployment)  |  nine related tables"),
    ]
    for y, h, w, title, body in layers:
        box(ax, 0.07, y, w, h, "", fc="#f7fdf8", ec=GREEN)
        ax.text(0.5, y + h - 0.035, title, ha="center", va="center", fontsize=11,
                fontweight="bold", color=GREEN_DARK)
        ax.text(0.5, y + h / 2 - 0.035, body, ha="center", va="center", fontsize=8.6, color=GREY)

    arrow(ax, (0.5, 0.76), (0.5, 0.705), style="<|-|>")
    arrow(ax, (0.5, 0.56), (0.5, 0.505), style="<|-|>")
    arrow(ax, (0.5, 0.36), (0.5, 0.305), style="<|-|>")

    box(ax, 0.08, 0.015, 0.84, 0.075,
        "Cross-cutting controls: sessions, CSRF tokens, bcrypt password hashing, role-based access, validation, activity logging",
        fc="#ecfdf5", ec=GREEN, size=8.4)

    ax.text(0.96, 0.55, "Deployment\n\nXAMPP\n(localhost)\n\nVercel\nserverless\nPHP router",
            ha="center", va="center", fontsize=8, color=GREEN_DARK, rotation=90)
    save(fig, "system_architecture.png")


def use_case():
    fig, ax = canvas(11, 7.6)
    ax.text(0.5, 0.965, "Use Case Model", ha="center", fontsize=15, fontweight="bold", color=GREEN_DARK)
    box(ax, 0.25, 0.05, 0.50, 0.86, "", fc="#fbfefb", ec=GREEN)
    ax.text(0.5, 0.885, "Tea Collection Management System", ha="center", fontsize=10,
            fontweight="bold", color=GREEN_DARK)

    use_cases = [
        (0.50, 0.81, "Sign in and manage session"),
        (0.50, 0.715, "Register and maintain farmers"),
        (0.50, 0.62, "Manage collection centres"),
        (0.50, 0.525, "Record daily tea collections"),
        (0.50, 0.43, "Inspect quality and assign grades"),
        (0.50, 0.335, "Manage deductions"),
        (0.50, 0.24, "Process payments and print receipts"),
        (0.50, 0.145, "View reports and export CSV"),
    ]
    for x, y, label in use_cases:
        e = Ellipse((x, y), 0.40, 0.070, facecolor=GREEN_LIGHT, edgecolor=GREEN, linewidth=1.1)
        ax.add_patch(e)
        ax.text(x, y, label, ha="center", va="center", fontsize=8.2)

    actors = [
        (0.07, 0.63, "Admin"),
        (0.07, 0.34, "Clerk / Collector"),
        (0.93, 0.43, "Accountant"),
    ]
    for x, y, name in actors:
        ax.plot([x], [y + 0.055], marker="o", markersize=10, color=GREEN_DARK)
        ax.plot([x, x], [y + 0.045, y - 0.01], color=GREEN_DARK, linewidth=1.6)
        ax.plot([x - 0.02, x + 0.02], [y + 0.025, y + 0.025], color=GREEN_DARK, linewidth=1.6)
        ax.plot([x - 0.018, x, x + 0.018], [y - 0.045, y - 0.01, y - 0.045], color=GREEN_DARK, linewidth=1.6)
        ax.text(x, y - 0.075, name, ha="center", fontsize=9, fontweight="bold")

    for yy in [0.81, 0.715, 0.62, 0.525, 0.43]:
        ax.plot([0.095, 0.30], [0.63, yy], color=GREY, linewidth=0.9)
    for yy in [0.525, 0.43]:
        ax.plot([0.095, 0.30], [0.34, yy], color=GREY, linewidth=0.9)
    for yy in [0.81, 0.43, 0.335, 0.24, 0.145]:
        ax.plot([0.905, 0.70], [0.43, yy], color=GREY, linewidth=0.9)

    box(ax, 0.27, 0.005, 0.46, 0.04,
        "Admin: users, settings, activity logs and all modules",
        fc="#f3f4f6", ec=GREY, size=7.6)
    save(fig, "use_case.png")


def er_diagram():
    fig, ax = canvas(12, 8.4)
    ax.text(0.5, 0.975, "Entity Relationship Diagram", ha="center", fontsize=15,
            fontweight="bold", color=GREEN_DARK)

    def entity(x, y, w, h, name, fields):
        box(ax, x, y, w, h, "", fc="#f7fdf8", ec=GREEN_DARK, radius=0.015)
        ax.text(x + w / 2, y + h - 0.022, name, ha="center", va="center", fontsize=8.8,
                fontweight="bold", color=GREEN_DARK)
        ax.plot([x, x + w], [y + h - 0.045, y + h - 0.045], color=GREEN_DARK, linewidth=0.8)
        ty = y + h - 0.065
        for f in fields:
            ax.text(x + 0.008, ty, f, ha="left", va="center", fontsize=6.8, color="#1f2937")
            ty -= 0.026

    entity(0.06, 0.76, 0.20, 0.19, "users",
           ["id (PK)", "username (UQ)", "password_hash", "full_name", "role", "status", "last_login"])
    entity(0.06, 0.48, 0.20, 0.20, "collection_centers",
           ["id (PK)", "center_code (UQ)", "center_name", "location", "clerk_in_charge", "status"])
    entity(0.06, 0.18, 0.20, 0.20, "activity_logs",
           ["id (PK)", "user_id (FK)", "action", "module", "details", "ip_address", "created_at"])
    entity(0.36, 0.35, 0.22, 0.32, "farmers",
           ["id (PK)", "farmer_code (UQ)", "full_name", "national_id", "phone", "collection_center_id (FK)", "date_registered", "status"])
    entity(0.63, 0.52, 0.21, 0.28, "tea_collections",
           ["id (PK)", "farmer_id (FK)", "collection_center_id (FK)", "collection_date", "quantity_kg", "rate_per_kg", "gross_amount", "quality_grade", "status"])
    entity(0.63, 0.82, 0.21, 0.15, "tea_quality",
           ["id (PK)", "collection_id (FK, UQ)", "farmer_id (FK)", "quality_status", "grade", "moisture_percent", "inspection_date"])
    entity(0.63, 0.21, 0.21, 0.26, "payments",
           ["id (PK)", "farmer_id (FK)", "period_start", "period_end", "gross_amount", "total_deductions", "net_payable", "amount_paid", "balance"])
    entity(0.63, 0.02, 0.21, 0.16, "deductions",
           ["id (PK)", "farmer_id (FK)", "deduction_date", "deduction_type", "amount", "payment_id (FK)"])
    entity(0.36, 0.05, 0.22, 0.17, "system_settings",
           ["id (PK)", "setting_key (UQ)", "setting_value", "updated_at"])

    # Relationships
    def rel(a, b, label, rad=0.0):
        mid = ((a[0] + b[0]) / 2, (a[1] + b[1]) / 2 + 0.018)
        arrow(ax, a, b, color=GREY, style="-", rad=rad)
        ax.text(mid[0], mid[1], label, ha="center", va="center", fontsize=6.6,
                color=GREY, backgroundcolor=WHITE)

    rel((0.26, 0.83), (0.36, 0.62), "1:N creates", rad=0.05)
    rel((0.26, 0.58), (0.36, 0.55), "1:N assigned", rad=0.0)
    rel((0.58, 0.62), (0.63, 0.66), "1:N delivers", rad=0.0)
    rel((0.58, 0.44), (0.63, 0.38), "1:N paid", rad=-0.05)
    rel((0.58, 0.40), (0.63, 0.12), "1:N charged", rad=0.12)
    rel((0.735, 0.82), (0.735, 0.80), "1:1 inspected", rad=0.0)
    rel((0.735, 0.21), (0.735, 0.18), "1:N applied", rad=0.0)
    rel((0.05, 0.76), (0.05, 0.38), "1:N records", rad=0.0)
    save(fig, "er_diagram.png")


def data_flow():
    fig, ax = canvas(11, 6.6)
    ax.text(0.5, 0.965, "Context-Level Data Flow Diagram", ha="center", fontsize=15,
            fontweight="bold", color=GREEN_DARK)

    box(ax, 0.06, 0.67, 0.19, 0.10, "Farmer", size=10, fc="#f3f4f6", ec=GREY)
    box(ax, 0.06, 0.46, 0.19, 0.10, "Clerk /\nCollector", size=10, fc="#f3f4f6", ec=GREY)
    box(ax, 0.06, 0.25, 0.19, 0.10, "Accountant", size=10, fc="#f3f4f6", ec=GREY)
    box(ax, 0.06, 0.04, 0.19, 0.10, "Administrator", size=10, fc="#f3f4f6", ec=GREY)

    e = Ellipse((0.48, 0.48), 0.24, 0.34, facecolor="#dcfce7", edgecolor=GREEN_DARK, linewidth=1.6)
    ax.add_patch(e)
    ax.text(0.48, 0.545, "0", ha="center", fontsize=14, fontweight="bold", color=GREEN_DARK)
    ax.text(0.48, 0.50, "Tea Collection\nManagement\nSystem", ha="center", va="center", fontsize=10, fontweight="bold")

    box(ax, 0.73, 0.63, 0.24, 0.12, "Farmers, centres,\ncollections and quality", size=8.5)
    box(ax, 0.73, 0.44, 0.24, 0.12, "Deductions, payments\nand balances", size=8.5)
    box(ax, 0.73, 0.25, 0.24, 0.12, "Users, settings and\nactivity logs", size=8.5)

    ax.text(0.48, 0.80, "Data stores", ha="center", fontsize=9, fontweight="bold", color=GREEN_DARK)

    arrow(ax, (0.25, 0.72), (0.37, 0.58), "delivery and\nregistration details", rad=0.05)
    arrow(ax, (0.25, 0.51), (0.36, 0.51), "collection and\nquality data", rad=0.0)
    arrow(ax, (0.25, 0.30), (0.37, 0.42), "deduction and\npayment requests", rad=-0.05)
    arrow(ax, (0.25, 0.09), (0.37, 0.34), "user and\nconfiguration data", rad=-0.08)

    arrow(ax, (0.60, 0.58), (0.73, 0.69), "farmer records", rad=-0.05)
    arrow(ax, (0.60, 0.50), (0.73, 0.50), "payment records", rad=0.0)
    arrow(ax, (0.60, 0.39), (0.73, 0.31), "audit records", rad=0.05)

    arrow(ax, (0.37, 0.58), (0.25, 0.72), "receipts and\nbalances", rad=0.05, style="-|>")
    arrow(ax, (0.36, 0.51), (0.25, 0.51), "accepted weight\nand grade", style="-|>")
    arrow(ax, (0.37, 0.42), (0.25, 0.30), "payment\nstatement", rad=-0.05, style="-|>")
    arrow(ax, (0.37, 0.34), (0.25, 0.09), "reports and\nconfiguration", rad=-0.08, style="-|>")

    box(ax, 0.36, 0.92, 0.28, 0.035, "External entities and system boundary", fc="#f9fafb", ec=GREY, size=7.2)
    save(fig, "data_flow.png")


if __name__ == "__main__":
    conceptual_framework()
    system_architecture()
    use_case()
    er_diagram()
    data_flow()
