"""Shared helpers for the DOCX documentation and user manual."""
from pathlib import Path

from PIL import Image, ImageOps
from docx import Document
from docx.enum.section import WD_SECTION
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_BREAK, WD_LINE_SPACING
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Cm, Inches, Pt, RGBColor

FONT = "Times New Roman"
GREEN = "14532D"
GREEN_LIGHT = "E8F6EC"
GREY = "6B7280"


def base_document():
    doc = Document()
    section = doc.sections[0]
    set_page(section)
    set_style(doc)
    enable_update_fields(doc)
    return doc


def set_page(section):
    section.page_width = Cm(21.0)
    section.page_height = Cm(29.7)
    section.top_margin = Cm(2.54)
    section.bottom_margin = Cm(2.54)
    section.left_margin = Cm(3.17)
    section.right_margin = Cm(2.54)
    section.header_distance = Cm(1.25)
    section.footer_distance = Cm(1.25)


def _style_font(style, size=12, bold=False, italic=False, color="000000"):
    style.font.name = FONT
    style.font.size = Pt(size)
    style.font.bold = bold
    style.font.italic = italic
    style.font.color.rgb = RGBColor.from_string(color)
    rpr = style.element.get_or_add_rPr()
    rfonts = rpr.find(qn("w:rFonts"))
    if rfonts is None:
        rfonts = OxmlElement("w:rFonts")
        rpr.append(rfonts)
    for attr in ("w:ascii", "w:hAnsi", "w:cs", "w:eastAsia"):
        rfonts.set(qn(attr), FONT)


def set_style(doc):
    normal = doc.styles["Normal"]
    _style_font(normal, 12)
    pf = normal.paragraph_format
    pf.line_spacing_rule = WD_LINE_SPACING.ONE_POINT_FIVE
    pf.space_after = Pt(6)
    pf.space_before = Pt(0)
    pf.alignment = WD_ALIGN_PARAGRAPH.JUSTIFY

    for name, size, bold, before, after in [
        ("Heading 1", 14, True, 0, 12),
        ("Heading 2", 12, True, 12, 6),
        ("Heading 3", 12, True, 10, 4),
    ]:
        st = doc.styles[name]
        _style_font(st, size, bold=bold)
        pf = st.paragraph_format
        pf.line_spacing_rule = WD_LINE_SPACING.SINGLE
        pf.space_before = Pt(before)
        pf.space_after = Pt(after)
        pf.keep_with_next = True
        pf.alignment = WD_ALIGN_PARAGRAPH.LEFT
        pf.first_line_indent = Cm(0)
    doc.styles["Heading 3"].font.italic = True

    for name in ("Title", "Subtitle"):
        try:
            st = doc.styles[name]
            _style_font(st, 20 if name == "Title" else 14, bold=(name == "Title"))
        except KeyError:
            pass

    def custom(name, size, bold=False, italic=False, align=WD_ALIGN_PARAGRAPH.LEFT,
               before=0, after=6, spacing=WD_LINE_SPACING.SINGLE, color="000000",
               keep_next=False, page_break=False):
        if name in [s.name for s in doc.styles]:
            st = doc.styles[name]
        else:
            from docx.enum.style import WD_STYLE_TYPE
            st = doc.styles.add_style(name, WD_STYLE_TYPE.PARAGRAPH)
        _style_font(st, size, bold, italic, color)
        pf = st.paragraph_format
        pf.alignment = align
        pf.space_before = Pt(before)
        pf.space_after = Pt(after)
        pf.line_spacing_rule = spacing
        pf.keep_with_next = keep_next
        pf.page_break_before = page_break
        pf.first_line_indent = Cm(0)
        return st

    custom("FrontHeading", 14, bold=True, align=WD_ALIGN_PARAGRAPH.CENTER,
           before=0, after=18, page_break=True)
    custom("FrontSubheading", 12, bold=True, align=WD_ALIGN_PARAGRAPH.LEFT,
           before=12, after=6)
    custom("CoverTitle", 18, bold=True, align=WD_ALIGN_PARAGRAPH.CENTER,
           before=0, after=18, spacing=WD_LINE_SPACING.ONE_POINT_FIVE)
    custom("CoverText", 12, align=WD_ALIGN_PARAGRAPH.CENTER, before=0, after=12,
           spacing=WD_LINE_SPACING.ONE_POINT_FIVE)
    custom("CoverMeta", 12, bold=True, align=WD_ALIGN_PARAGRAPH.CENTER,
           before=0, after=6, spacing=WD_LINE_SPACING.SINGLE)
    custom("TableCaption", 10, bold=True, before=10, after=4, keep_next=True)
    custom("FigureCaption", 10, italic=True, align=WD_ALIGN_PARAGRAPH.CENTER,
           before=4, after=12)
    custom("TableText", 9.5, before=0, after=0, spacing=WD_LINE_SPACING.SINGLE)
    custom("TableHeader", 9.5, bold=True, before=0, after=0,
           spacing=WD_LINE_SPACING.SINGLE)
    custom("Reference", 12, before=0, after=6, spacing=WD_LINE_SPACING.ONE_POINT_FIVE)
    custom("BulletText", 12, before=0, after=3)
    custom("CodeBlock", 8.5, before=2, after=2, spacing=WD_LINE_SPACING.SINGLE)


def enable_update_fields(doc):
    settings = doc.settings.element
    update = settings.find(qn("w:updateFields"))
    if update is None:
        update = OxmlElement("w:updateFields")
        settings.append(update)
    update.set(qn("w:val"), "true")


def set_page_number_format(section, fmt="decimal", start=1):
    sect_pr = section._sectPr
    pg = sect_pr.find(qn("w:pgNumType"))
    if pg is None:
        pg = OxmlElement("w:pgNumType")
        sect_pr.append(pg)
    pg.set(qn("w:fmt"), fmt)
    pg.set(qn("w:start"), str(start))


def add_page_field(paragraph):
    paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = paragraph.add_run()
    fld_begin = OxmlElement("w:fldChar")
    fld_begin.set(qn("w:fldCharType"), "begin")
    instr = OxmlElement("w:instrText")
    instr.set(qn("xml:space"), "preserve")
    instr.text = " PAGE "
    fld_sep = OxmlElement("w:fldChar")
    fld_sep.set(qn("w:fldCharType"), "separate")
    text = OxmlElement("w:t")
    text.text = "1"
    fld_end = OxmlElement("w:fldChar")
    fld_end.set(qn("w:fldCharType"), "end")
    run._r.append(fld_begin)
    run._r.append(instr)
    run._r.append(fld_sep)
    run._r.append(text)
    run._r.append(fld_end)
    run.font.name = FONT
    run.font.size = Pt(11)


def add_field(paragraph, instruction, placeholder=""):
    run = paragraph.add_run()
    fld_begin = OxmlElement("w:fldChar")
    fld_begin.set(qn("w:fldCharType"), "begin")
    instr = OxmlElement("w:instrText")
    instr.set(qn("xml:space"), "preserve")
    instr.text = instruction
    fld_sep = OxmlElement("w:fldChar")
    fld_sep.set(qn("w:fldCharType"), "separate")
    text = OxmlElement("w:t")
    text.text = placeholder
    fld_end = OxmlElement("w:fldChar")
    fld_end.set(qn("w:fldCharType"), "end")
    run._r.append(fld_begin)
    run._r.append(instr)
    run._r.append(fld_sep)
    run._r.append(text)
    run._r.append(fld_end)
    run.font.name = FONT
    run.font.size = Pt(12)
    return run


def new_section(doc, fmt="decimal", start=1, numbered=True):
    section = doc.add_section(WD_SECTION.NEW_PAGE)
    set_page(section)
    section.footer.is_linked_to_previous = False
    footer = section.footer
    footer.paragraphs[0].text = ""
    if numbered:
        add_page_field(footer.paragraphs[0])
    set_page_number_format(section, fmt, start)
    return section


def front_heading(doc, text):
    p = doc.add_paragraph(style="FrontHeading")
    p.add_run(text.upper())
    return p


def h1(doc, text):
    p = doc.add_paragraph(text.upper(), style="Heading 1")
    p.paragraph_format.page_break_before = True
    return p


def h2(doc, text):
    return doc.add_paragraph(text, style="Heading 2")


def h3(doc, text):
    return doc.add_paragraph(text, style="Heading 3")


def _add_rich_text(paragraph, text):
    """Add text, turning **bold** and `code` markers into formatted runs."""
    import re
    from docx.shared import Pt

    tokens = re.split(r"(\*\*.+?\*\*|`.+?`)", text)
    for token in tokens:
        if not token:
            continue
        if token.startswith("**") and token.endswith("**") and len(token) > 4:
            run = paragraph.add_run(token[2:-2])
            run.bold = True
        elif token.startswith("`") and token.endswith("`") and len(token) > 2:
            run = paragraph.add_run(token[1:-1])
            run.font.name = "Consolas"
            run.font.size = Pt(10.5)
        else:
            paragraph.add_run(token)


def para(doc, text="", first_indent=False, align=None, space_after=None, style=None):
    p = doc.add_paragraph(style=style) if style else doc.add_paragraph()
    _add_rich_text(p, text)
    if first_indent:
        p.paragraph_format.first_line_indent = Cm(1.27)
    if align is not None:
        p.alignment = align
    if space_after is not None:
        p.paragraph_format.space_after = Pt(space_after)
    return p


def bold_para(doc, label, text):
    p = doc.add_paragraph()
    r = p.add_run(label)
    r.bold = True
    p.add_run(text)
    return p


def bullets(doc, items, numbered=False):
    """Write a list with explicit markers.

    Explicit markers avoid Word continuing the numbering of an earlier list,
    which happens with the built-in List Number style across a long document.
    """
    for index, item in enumerate(items, 1):
        p = doc.add_paragraph()
        pf = p.paragraph_format
        pf.left_indent = Cm(0.9)
        pf.first_line_indent = Cm(-0.9)
        pf.space_after = Pt(3)
        pf.line_spacing_rule = WD_LINE_SPACING.ONE_POINT_FIVE
        pf.alignment = WD_ALIGN_PARAGRAPH.LEFT
        pf.tab_stops.add_tab_stop(Cm(0.9))
        marker = f"{index}." if numbered else "•"
        _add_rich_text(p, f"{marker}\t{item}")


def set_cell_shading(cell, color):
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = OxmlElement("w:shd")
    shd.set(qn("w:val"), "clear")
    shd.set(qn("w:color"), "auto")
    shd.set(qn("w:fill"), color)
    tc_pr.append(shd)


def set_cell_margins(cell, top=60, start=80, bottom=60, end=80):
    tc = cell._tc
    tc_pr = tc.get_or_add_tcPr()
    tc_mar = OxmlElement("w:tcMar")
    for m, v in (("top", top), ("start", start), ("bottom", bottom), ("end", end)):
        node = OxmlElement(f"w:{m}")
        node.set(qn("w:w"), str(v))
        node.set(qn("w:type"), "dxa")
        tc_mar.append(node)
    tc_pr.append(tc_mar)


def set_repeat_header(row):
    tr_pr = row._tr.get_or_add_trPr()
    header = OxmlElement("w:tblHeader")
    header.set(qn("w:val"), "true")
    tr_pr.append(header)


def add_table(doc, caption, headers, rows, widths=None, font_size=9.5, rich=True):
    if widths:
        total = sum(widths)
        limit = 15.2
        if total > limit:
            widths = [w * limit / total for w in widths]
    if caption:
        p = doc.add_paragraph(style="TableCaption")
        p.add_run(caption)
    table = doc.add_table(rows=1, cols=len(headers))
    table.style = "Table Grid"
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    table.autofit = True
    hdr = table.rows[0]
    set_repeat_header(hdr)
    for i, text in enumerate(headers):
        cell = hdr.cells[i]
        cell.text = ""
        p = cell.paragraphs[0]
        p.style = doc.styles["TableHeader"]
        run = p.add_run(text)
        run.bold = True
        run.font.color.rgb = RGBColor(0xFF, 0xFF, 0xFF)
        run.font.size = Pt(font_size)
        set_cell_shading(cell, GREEN)
        set_cell_margins(cell)
        if widths:
            cell.width = Cm(widths[i])
    for r_idx, row in enumerate(rows):
        cells = table.add_row().cells
        for i, value in enumerate(row):
            cell = cells[i]
            cell.text = ""
            p = cell.paragraphs[0]
            p.style = doc.styles["TableText"]
            if rich:
                _add_rich_text(p, str(value))
                for run in p.runs:
                    run.font.size = Pt(font_size)
            else:
                run = p.add_run(str(value))
                run.font.size = Pt(font_size)
            set_cell_margins(cell)
            if widths:
                cell.width = Cm(widths[i])
        if r_idx % 2 == 1:
            for cell in cells:
                set_cell_shading(cell, "F3FAF5")
    doc.add_paragraph().paragraph_format.space_after = Pt(2)
    return table


def prepare_image(path, max_height=1250, border=True):
    source = Path(path)
    cache = source.parent / "prepared"
    cache.mkdir(exist_ok=True)
    target = cache / (source.stem + ".png")
    with Image.open(source) as im:
        im = im.convert("RGB")
        if im.height > max_height:
            im = im.crop((0, 0, im.width, max_height))
        if border:
            im = ImageOps.expand(im, border=2, fill=(209, 213, 219))
        im.save(target, "PNG", optimize=True)
    return target


def figure(doc, path, caption, width=6.2, max_height=1250, source_is_screenshot=True):
    img = prepare_image(path, max_height=max_height) if source_is_screenshot else Path(path)
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_before = Pt(6)
    p.paragraph_format.space_after = Pt(2)
    p.paragraph_format.keep_with_next = True
    p.add_run().add_picture(str(img), width=Inches(width))
    cap = doc.add_paragraph(style="FigureCaption")
    cap.add_run(caption)


def add_toc(doc, instruction='TOC \\o "1-3" \\h \\z \\u', placeholder="Right-click and update the field to generate the table of contents."):
    p = doc.add_paragraph()
    p.paragraph_format.space_after = Pt(6)
    add_field(p, instruction, placeholder)
    return p


def page_break(doc):
    doc.add_page_break()
