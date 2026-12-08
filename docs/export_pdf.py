"""Open each DOCX in Word, refresh fields (TOC), save, and export a PDF."""
import pathlib
import sys
import time

import win32com.client

DOCS = pathlib.Path(__file__).resolve().parent
FILES = ["Project_Documentation.docx", "User_Manual.docx"]

WD_FIELD_PAGE = 33  # not used directly
WD_EXPORT_FORMAT_PDF = 17


def main():
    word = win32com.client.DispatchEx("Word.Application")
    word.Visible = False
    word.DisplayAlerts = 0
    try:
        for name in FILES:
            path = DOCS / name
            print("opening", path)
            doc = word.Documents.Open(str(path))
            # Update all fields in the document (including TOC and page numbers).
            doc.Fields.Update()
            for story in doc.StoryRanges:
                story.Fields.Update()
            # TOC fields may need two passes to settle page numbers.
            doc.Fields.Update()
            doc.Repaginate()
            doc.Save()
            pdf = str(path.with_suffix(".pdf"))
            doc.ExportAsFixedFormat(
                OutputFileName=pdf,
                ExportFormat=WD_EXPORT_FORMAT_PDF,
                OpenAfterExport=False,
                OptimizeFor=1,
                CreateBookmarks=1,
            )
            print("written", pdf)
            doc.Close(False)
            time.sleep(1)
    finally:
        word.Quit()


if __name__ == "__main__":
    sys.exit(main())
