"""Assemble the academic project documentation.

Run:  python docs/build_all.py
Output: docs/Project_Documentation.docx
"""
from pathlib import Path

from docx_helpers import base_document, new_section
from build_documentation import cover, front_matter, chapter_one, chapter_two
from chapters_rest import chapter_three, chapter_four, chapter_five, references, appendices

OUT = Path(__file__).resolve().parent / "Project_Documentation.docx"


def main():
    doc = base_document()
    cover(doc)
    front_matter(doc)

    # Main body uses decimal page numbers starting at 1.
    new_section(doc, fmt="decimal", start=1, numbered=True)

    chapter_one(doc)
    chapter_two(doc)
    chapter_three(doc)
    chapter_four(doc)
    chapter_five(doc)
    references(doc)
    appendices(doc)

    doc.core_properties.title = (
        "Tea Collection Management System for Tea Farmers and Collection Centers"
    )
    doc.core_properties.author = "Joshua Kipkoech"
    doc.core_properties.subject = "Diploma in Business Information Technology project"
    doc.core_properties.keywords = (
        "tea collection, management system, PHP, MySQL, PostgreSQL, payments, reports"
    )
    doc.save(OUT)
    print("written", OUT)


if __name__ == "__main__":
    main()
